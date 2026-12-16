<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\Checkin;
use App\Model\Entity\Invitation;
use App\Model\Table\CheckinsTable;
use App\Model\Table\InvitationsTable;
use App\Site;
use Cake\Database\Expression\QueryExpression;
use Cake\ORM\Exception\PersistenceFailedException;
use Cake\ORM\Locator\LocatorAwareTrait;
use Exception;
use LogicException;

/**
 * Undangan Civil Bukber berkode QR.
 *
 * Keamanan & keakuratan check-in:
 * - Token QR = 128 bit acak (tidak bisa ditebak); DB menyimpan hash SHA-256 untuk pencarian dan salinan terenkripsi
 *   (SecretBox) agar panitia bisa menampilkan ulang tautan. Token dapat diganti (QR lama langsung tidak berlaku).
 * - Check-in memakai SATU perintah UPDATE bersyarat (checked_in + n <= quota, status disetujui, tidak terhapus).
 *   Basis data mengunci baris itu, sehingga beberapa petugas yang memindai bersamaan tidak pernah melampaui kuota.
 * - Setiap pindaian membawa request_id unik dari perangkat: pengiriman ulang (sinyal putus, tombol ditekan dua kali)
 *   mengembalikan hasil yang sama tanpa menghitung dua kali.
 */
final class Invitations
{
    use LocatorAwareTrait;

    public const EVENT = 'bukber';
    private const CODE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    public function table(): InvitationsTable
    {
        $t = $this->fetchTable('Invitations');
        if (!$t instanceof InvitationsTable) {
            throw new LogicException('InvitationsTable tidak terdaftar.');
        }

        return $t;
    }

    public function checkins(): CheckinsTable
    {
        $t = $this->fetchTable('Checkins');
        if (!$t instanceof CheckinsTable) {
            throw new LogicException('CheckinsTable tidak terdaftar.');
        }

        return $t;
    }

    /** Kode pendek unik untuk pencarian manual, mis. BK-7F3K9. */
    public function newCode(): string
    {
        $t = $this->table();
        for ($i = 0; $i < 20; $i++) {
            $c = 'BK-';
            for ($j = 0; $j < 5; $j++) {
                $c .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
            if ($t->find()->where(['code' => $c])->count() === 0) {
                return $c;
            }
        }
        throw new LogicException('Gagal membuat kode unik.');
    }

    /** Terbitkan (atau ganti) token QR. Mengembalikan token mentah; QR lama otomatis tidak berlaku. */
    public function issueToken(Invitation $inv): string
    {
        $token = rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
        $inv->set('token_hash', hash('sha256', $token));
        $inv->set('token_enc', (new SecretBox())->seal($token));

        return $token;
    }

    public function token(Invitation $inv): ?string
    {
        return $inv->token_enc ? (new SecretBox())->open((string)$inv->token_enc) : null;
    }

    public static function url(string $token): string
    {
        return Site::url() . '/u/' . $token;
    }

    public function link(Invitation $inv): ?string
    {
        $t = $this->token($inv);

        return $t !== null && $t !== '' ? self::url($t) : null;
    }

    /** Ambil token dari isi QR: tautan undangan (…/u/TOKEN) atau token mentah. */
    public static function parseScan(string $raw): ?string
    {
        $raw = trim($raw);
        if (preg_match('~/u/([A-Za-z0-9_-]{22})(?:[/?#].*)?$~', $raw, $m) === 1) {
            return $m[1];
        }

        return preg_match('/^[A-Za-z0-9_-]{22}$/', $raw) === 1 ? $raw : null;
    }

    public function findByToken(string $token): ?Invitation
    {
        if (preg_match('/^[A-Za-z0-9_-]{22}$/', $token) !== 1) {
            return null;
        }
        $i = $this->table()->find()->where(['token_hash' => hash('sha256', $token), 'deleted IS' => null])->first();

        return $i instanceof Invitation ? $i : null;
    }

    /**
     * Check-in atomik & idempoten.
     *
     * @return array{result:string, count:int, duplicate:bool, invitation:?\App\Model\Entity\Invitation}
     */
    public function checkIn(?int $invitationId, int $count, ?int $userId, string $requestId, string $device = '', string $method = 'qr'): array
    {
        $requestId = substr(preg_replace('/[^A-Za-z0-9_-]/', '', $requestId) ?? '', 0, 48);
        if ($requestId === '') {
            $requestId = bin2hex(random_bytes(16));
        }
        // Kunci idempoten dicakup per undangan: id kiriman yang sama untuk undangan lain tidak dianggap duplikat.
        $requestId = ($invitationId ?? 0) . ':' . $requestId;
        $prior = $this->prior($requestId);
        if ($prior !== null) {
            return $prior;
        }
        $count = max(1, min(Invitation::MAX_QUOTA, $count));
        $inv = null;
        $result = 'invalid';
        $applied = 0;
        try {
            $this->table()->getConnection()->transactional(function () use (
                $invitationId,
                $count,
                $userId,
                $requestId,
                $device,
                $method,
                &$inv,
                &$result,
                &$applied,
            ): void {
                $t = $this->table();
                $affected = 0;
                if ($invitationId !== null) {
                    $now = Clock::now();
                    $affected = $t->updateQuery()
                        ->set(fn(QueryExpression $e): QueryExpression => $e->add('checked_in = checked_in + ' . $count))
                        ->set(fn(QueryExpression $e): QueryExpression => $e->add('first_checkin_at = COALESCE(first_checkin_at, :now)'))
                        ->set(['last_checkin_at' => $now])
                        ->bind(':now', $now, 'datetime')
                        ->where([
                            'id' => $invitationId, 'status' => 'approved', 'deleted IS' => null,
                            fn(QueryExpression $e): QueryExpression => $e->add('checked_in + ' . $count . ' <= quota'),
                        ])
                        ->execute()->rowCount();
                    $found = $t->find()->where(['id' => $invitationId, 'deleted IS' => null])->first();
                    $inv = $found instanceof Invitation ? $found : null;
                }
                if ($affected === 1) {
                    $result = 'ok';
                    $applied = $count;
                } elseif ($inv === null) {
                    $result = 'invalid';
                } elseif ($inv->status === 'revoked' || $inv->status === 'rejected') {
                    $result = 'revoked';
                } elseif ($inv->status !== 'approved') {
                    $result = 'pending';
                } elseif ($inv->remaining() === 0) {
                    $result = 'full';
                } else {
                    $result = 'over';
                }
                $row = $this->checkins()->newEmptyEntity();
                $row->patch([
                    'invitation_id' => $inv?->id, 'request_id' => $requestId, 'result' => $result, 'count' => $applied,
                    'after_count' => $inv?->checked_in, 'user_id' => $userId, 'device' => mb_substr($device, 0, 40) ?: null, 'method' => $method,
                ], ['guard' => false]);
                $this->checkins()->saveOrFail($row);
            });
        } catch (Exception $e) {
            // Permintaan yang sama dikirim dua kali bersamaan: yang kalah membatalkan transaksinya dan memakai hasil pemenang.
            if (UniqueViolation::is($e) || $e instanceof PersistenceFailedException) {
                $prior = $this->prior($requestId);
                if ($prior !== null) {
                    return $prior;
                }
            }
            throw $e;
        }

        return ['result' => $result, 'count' => $applied, 'duplicate' => false, 'invitation' => $inv];
    }

    /** Koreksi jumlah hadir (salah hitung), tercatat sebagai "undo". */
    public function adjust(Invitation $inv, int $minus, ?int $userId): bool
    {
        $minus = max(1, $minus);
        $t = $this->table();
        $ok = $t->getConnection()->transactional(function () use ($t, $inv, $minus, $userId): bool {
            $n = $t->updateQuery()
                ->set(fn(QueryExpression $e): QueryExpression => $e->add('checked_in = checked_in - ' . $minus))
                ->where(['id' => $inv->id, fn(QueryExpression $e): QueryExpression => $e->add('checked_in >= ' . $minus)])
                ->execute()->rowCount();
            if ($n !== 1) {
                return false;
            }
            $fresh = $t->get($inv->id);
            $row = $this->checkins()->newEmptyEntity();
            $row->patch([
                'invitation_id' => $inv->id, 'request_id' => 'undo-' . bin2hex(random_bytes(12)), 'result' => 'undo',
                'count' => -$minus, 'after_count' => (int)$fresh->get('checked_in'), 'user_id' => $userId, 'method' => 'koreksi',
            ], ['guard' => false]);
            $this->checkins()->saveOrFail($row);

            return true;
        });

        return (bool)$ok;
    }

    /** @return array{result:string, count:int, duplicate:bool, invitation:?\App\Model\Entity\Invitation}|null */
    private function prior(string $requestId): ?array
    {
        $c = $this->checkins()->find()->where(['request_id' => $requestId])->first();
        if (!$c instanceof Checkin) {
            return null;
        }
        $inv = $c->invitation_id ? $this->table()->find()->where(['id' => $c->invitation_id])->first() : null;

        return ['result' => $c->result, 'count' => $c->count, 'duplicate' => true, 'invitation' => $inv instanceof Invitation ? $inv : null];
    }

    /**
     * Ringkasan untuk dasbor & pemindai.
     *
     * @return array{invitations:int, pending:int, approved:int, people:int, arrived:int, remaining:int, groupsFull:int, groupsPartial:int}
     */
    public function stats(): array
    {
        $rows = $this->table()->find()->select(['status', 'quota', 'checked_in'])->where([
            'deleted IS' => null,
            'event_slug' => self::EVENT,
        ])->disableHydration()->all();
        $s = ['invitations' => 0, 'pending' => 0, 'approved' => 0, 'people' => 0, 'arrived' => 0, 'remaining' => 0, 'groupsFull' => 0, 'groupsPartial' => 0];
        foreach ($rows as $r) {
            $s['invitations']++;
            if ($r['status'] === 'pending') {
                $s['pending']++;
            }
            if ($r['status'] !== 'approved') {
                continue;
            }
            $s['approved']++;
            $s['people'] += (int)$r['quota'];
            $s['arrived'] += (int)$r['checked_in'];
            if ((int)$r['checked_in'] >= (int)$r['quota']) {
                $s['groupsFull']++;
            } elseif ((int)$r['checked_in'] > 0) {
                $s['groupsPartial']++;
            }
        }
        $s['remaining'] = max(0, $s['people'] - $s['arrived']);

        return $s;
    }

    /** Teks pesan WhatsApp undangan (tanpa data pribadi lain selain nama penerima). */
    public static function waText(Invitation $inv, string $link): string
    {
        $who = $inv->kind === 'kelompok' ? ' (berlaku untuk ' . (int)$inv->quota . ' orang)' : '';

        return 'Assalamu\'alaikum ' . $inv->name . ",\n\nAnda diundang ke Civil Bukber, rangkaian " . Site::NAME . '.' . "\n"
            . 'Undangan & kode QR masuk' . $who . ":\n" . $link . "\n\n"
            . 'Tunjukkan kode QR ini kepada panitia di pintu masuk. Mohon tidak membagikan tautan ini kepada orang lain.' . "\n\n"
            . 'Panitia 70th Teknik Sipil ITS';
    }

    public static function waLink(Invitation $inv, string $link): string
    {
        $n = $inv->waNumber();

        return 'https://wa.me/' . ($n !== '' ? $n : '') . '?text=' . rawurlencode(self::waText($inv, $link));
    }
}
