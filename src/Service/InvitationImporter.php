<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\Invitation;
use RuntimeException;

/**
 * Impor daftar undangan dari XLSX/CSV. Kolom dikenali dari judulnya (huruf besar/kecil bebas):
 * nama | angkatan | wa / no wa / whatsapp / hp / telepon | email | jumlah / kuota / orang | jenis.
 * Baris kosong dilewati; duplikat (nomor WA sama, atau nama+angkatan sama) tidak dibuat dua kali.
 */
final class InvitationImporter
{
    public const MAX_ROWS = 2000;
    private const HEADERS = [
        'name' => ['nama', 'name', 'nama lengkap', 'nama tamu'],
        'angkatan' => ['angkatan', 'tahun angkatan', 'nrp/angkatan'],
        'phone' => ['wa', 'no wa', 'nomor wa', 'whatsapp', 'no whatsapp', 'hp', 'no hp', 'telepon', 'telp', 'phone'],
        'email' => ['email', 'e-mail', 'surel'],
        'quota' => ['jumlah', 'jumlah orang', 'kuota', 'orang', 'quota', 'pax'],
        'kind' => ['jenis', 'tipe', 'kind'],
    ];

    /**
     * @return array{records:list<array<string, mixed>>, errors:list<string>, total:int}
     */
    public function parse(string $path, string $ext): array
    {
        $rows = $ext === 'xlsx' ? XlsxReader::rows($path) : self::csvRows($path);
        if ($rows === []) {
            throw new RuntimeException('Berkas kosong.');
        }
        $map = [];
        $headerRow = -1;
        foreach (array_slice($rows, 0, 5, true) as $ri => $row) {
            $map = self::mapHeader($row);
            if (isset($map['name'])) {
                $headerRow = (int)$ri;
                break;
            }
        }
        if ($headerRow < 0) {
            throw new RuntimeException('Kolom "Nama" tidak ditemukan. Baris judul minimal berisi kolom Nama.');
        }
        $records = [];
        $errors = [];
        foreach (array_slice($rows, $headerRow + 1, null, true) as $ri => $row) {
            $get = static fn(string $k): string => isset($map[$k]) ? trim((string)($row[$map[$k]] ?? '')) : '';
            $name = $get('name');
            if ($name === '' && implode('', array_map('strval', $row)) === '') {
                continue;
            }
            $line = (int)$ri + 1;
            $quotaRaw = $get('quota');
            $quota = $quotaRaw === '' ? 1 : (int)preg_replace('/\D+/', '', $quotaRaw);
            $kindRaw = mb_strtolower($get('kind'));
            $kind = $quota > 1 || str_contains($kindRaw, 'kel') || str_contains($kindRaw, 'kelu') ? 'kelompok' : 'individu';
            $rec = [
                'line' => $line, 'name' => mb_substr($name, 0, 160), 'angkatan' => mb_substr($get('angkatan'), 0, 40),
                'phone' => mb_substr($get('phone'), 0, 32), 'email' => mb_strtolower(mb_substr($get('email'), 0, 254)),
                'quota' => $quota, 'kind' => $kind, 'error' => null,
            ];
            if ($name === '') {
                $rec['error'] = 'Nama kosong';
            } elseif ($quota < 1 || $quota > Invitation::MAX_QUOTA) {
                $rec['error'] = 'Jumlah orang harus 1–' . Invitation::MAX_QUOTA;
            } elseif ($rec['email'] !== '' && filter_var($rec['email'], FILTER_VALIDATE_EMAIL) === false) {
                $rec['error'] = 'Email tidak valid';
            } elseif ($rec['phone'] !== '' && preg_match('/^\+?[0-9 ().-]{8,32}$/', $rec['phone']) !== 1) {
                $rec['error'] = 'Nomor WA tidak valid';
            }
            if ($rec['error'] !== null) {
                $errors[] = 'Baris ' . $line . ': ' . $rec['error'];
            }
            $records[] = $rec;
            if (count($records) > self::MAX_ROWS) {
                throw new RuntimeException('Terlalu banyak baris (maksimal ' . self::MAX_ROWS . ').');
            }
        }

        return ['records' => $records, 'errors' => $errors, 'total' => count($records)];
    }

    /**
     * Simpan baris valid sebagai undangan disetujui (sumber: impor) beserta token QR-nya.
     *
     * @param list<array<string, mixed>> $records
     * @return array{created:int, skipped:int, invalid:int}
     */
    public function apply(array $records): array
    {
        $svc = new Invitations();
        $t = $svc->table();
        $res = ['created' => 0, 'skipped' => 0, 'invalid' => 0];
        $seenPhone = [];
        $seenName = [];
        foreach ($t->find()->select(['name', 'angkatan', 'phone'])->where(['deleted IS' => null])->disableHydration()->all() as $r) {
            $d = (string)preg_replace('/\D+/', '', (string)$r['phone']);
            if ($d !== '') {
                $seenPhone[self::phoneKey($d)] = true;
            }
            $seenName[mb_strtolower(trim((string)$r['name']) . '|' . trim((string)$r['angkatan']))] = true;
        }
        $t->getConnection()->transactional(function () use ($records, $svc, $t, &$res, &$seenPhone, &$seenName): void {
            foreach ($records as $rec) {
                if (!empty($rec['error'])) {
                    $res['invalid']++;
                    continue;
                }
                $digits = (string)preg_replace('/\D+/', '', (string)$rec['phone']);
                $nameKey = mb_strtolower(trim((string)$rec['name']) . '|' . trim((string)$rec['angkatan']));
                if (($digits !== '' && isset($seenPhone[self::phoneKey($digits)])) || isset($seenName[$nameKey])) {
                    $res['skipped']++;
                    continue;
                }
                $inv = $t->newInvitation([
                    'name' => $rec['name'], 'angkatan' => $rec['angkatan'] ?: null, 'phone' => $rec['phone'] ?: null,
                    'email' => $rec['email'] ?: null, 'quota' => (int)$rec['quota'], 'kind' => $rec['kind'],
                ]);
                $inv->patch(['code' => $svc->newCode(), 'status' => 'approved', 'source' => 'import', 'event_slug' => Invitations::EVENT], ['guard' => false]);
                $svc->issueToken($inv);
                if ($inv->hasErrors() || !$t->save($inv)) {
                    $res['invalid']++;
                    continue;
                }
                if ($digits !== '') {
                    $seenPhone[self::phoneKey($digits)] = true;
                }
                $seenName[$nameKey] = true;
                $res['created']++;
            }
        });

        return $res;
    }

    /** 0812..., 62812..., 812... dianggap nomor yang sama. */
    private static function phoneKey(string $digits): string
    {
        return (string)preg_replace('/^(62|0)/', '', $digits);
    }

    /**
     * @param list<string> $row
     * @return array<string, int>
     */
    private static function mapHeader(array $row): array
    {
        $map = [];
        foreach ($row as $i => $cell) {
            $h = trim((string)preg_replace('/[^a-z0-9\/ -]+/', ' ', mb_strtolower((string)$cell)));
            $h = (string)preg_replace('/\s+/', ' ', $h);
            foreach (self::HEADERS as $key => $names) {
                if (!isset($map[$key]) && in_array($h, $names, true)) {
                    $map[$key] = (int)$i;
                }
            }
        }

        return $map;
    }

    /** @return list<list<string>> */
    private static function csvRows(string $path): array
    {
        $fh = fopen($path, 'rb');
        if ($fh === false) {
            throw new RuntimeException('Berkas tidak dapat dibaca.');
        }
        $first = (string)fgets($fh);
        rewind($fh);
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $out = [];
        while (($r = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
            $row = array_map(static fn($c): string => (string)$c, $r);
            if ($out === [] && isset($row[0])) {
                $row[0] = (string)preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
            }
            $out[] = array_map(static fn(string $c): string => preg_match("/^'[=+\-@]/", $c) ? substr($c, 1) : $c, $row);
        }
        fclose($fh);

        return $out;
    }
}
