<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Undangan acara (Civil Bukber). Satu undangan = satu QR; kuota = jumlah orang yang boleh masuk dengan QR ini
 * (1 untuk perorangan, N untuk kelompok/keluarga). checked_in hanya diubah lewat layanan check-in (atomik).
 *
 * @property int $id
 * @property string $event_slug
 * @property string $code
 * @property string|null $token_hash
 * @property string|null $token_enc
 * @property string $kind
 * @property string $name
 * @property string|null $angkatan
 * @property string|null $phone
 * @property string|null $email
 * @property int $quota
 * @property int $checked_in
 * @property string $status
 * @property string $source
 * @property string|null $notes
 * @property \Cake\I18n\DateTime|null $consent_at
 * @property \Cake\I18n\DateTime|null $sent_at
 * @property \Cake\I18n\DateTime|null $first_checkin_at
 * @property \Cake\I18n\DateTime|null $last_checkin_at
 * @property int $version
 * @property \Cake\I18n\DateTime|null $created
 */
class Invitation extends Entity
{
    public const KINDS = ['individu' => 'Perorangan', 'kelompok' => 'Kelompok/keluarga'];
    public const STATUSES = ['pending' => 'Menunggu persetujuan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'revoked' => 'Dicabut'];
    public const SOURCES = ['admin' => 'Input admin', 'import' => 'Impor', 'rsvp' => 'Daftar di situs'];
    public const MAX_QUOTA = 20;

    /**
     * Hanya data isian; token, kode, status, kehadiran, sumber, dan versi tidak pernah dari input massal.
     */
    protected array $_accessible = [
        '*' => false,
        'kind' => true, 'name' => true, 'angkatan' => true, 'phone' => true, 'email' => true, 'quota' => true, 'notes' => true,
    ];

    protected array $_hidden = ['token_hash', 'token_enc', 'phone', 'email'];

    public function remaining(): int
    {
        return max(0, (int)$this->quota - (int)$this->checked_in);
    }

    /** Status kehadiran untuk tampilan: belum | sebagian | lengkap. */
    public function presence(): string
    {
        if ((int)$this->checked_in <= 0) {
            return 'belum';
        }

        return $this->remaining() > 0 ? 'sebagian' : 'lengkap';
    }

    /** Nomor WA dalam format internasional tanpa tanda + (62...), atau '' bila kosong/tidak valid. */
    public function waNumber(): string
    {
        $d = (string)preg_replace('/\D+/', '', (string)$this->phone);
        if ($d === '') {
            return '';
        }
        if (str_starts_with($d, '0')) {
            $d = '62' . substr($d, 1);
        } elseif (str_starts_with($d, '8')) {
            $d = '62' . $d;
        }

        return strlen($d) >= 10 && strlen($d) <= 15 ? $d : '';
    }
}
