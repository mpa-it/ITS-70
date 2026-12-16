<?php
declare(strict_types=1);

namespace Sponsorship\Service;

use Cake\Core\Configure;
use finfo;
use RuntimeException;

/**
 * Proposal PDF disimpan DI LUAR webroot (storage/private/proposal/current.pdf), tidak pernah disajikan langsung
 * oleh web server. Unggah hanya oleh Super Admin: whitelist PDF (tanda %PDF- + finfo), batas ukuran, tulis atomik.
 */
final class ProposalStorage
{
    public const MAX_BYTES = 15 * 1024 * 1024;

    public function __construct(private readonly ?string $dir = null)
    {
    }

    public function path(): string
    {
        $dir = $this->dir ?? (string)(Configure::read('Proposal.dir') ?: ROOT . DS . 'storage' . DS . 'private' . DS . 'proposal');

        return rtrim($dir, '/\\') . DS . 'current.pdf';
    }

    public function exists(): bool
    {
        return is_file($this->path());
    }

    /** @return array{size:int, sha256:string}|null */
    public function info(): ?array
    {
        if (!$this->exists()) {
            return null;
        }

        return ['size' => (int)filesize($this->path()), 'sha256' => (string)hash_file('sha256', $this->path())];
    }

    /** @throws \RuntimeException pesan aman ditampilkan ke admin */
    public function storeFromPath(string $tmpPath, int $size): void
    {
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new RuntimeException('Ukuran berkas harus 1 B sampai 15 MB.');
        }
        if (!is_file($tmpPath)) {
            throw new RuntimeException('Berkas tidak ditemukan.');
        }
        $head = (string)file_get_contents($tmpPath, false, null, 0, 5);
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmpPath);
        if ($head !== '%PDF-' || $mime !== 'application/pdf') {
            throw new RuntimeException('Hanya berkas PDF yang diterima.');
        }
        $dir = dirname($this->path());
        if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder penyimpanan tidak dapat dibuat.');
        }
        $tmp = $dir . DS . '.upload-' . bin2hex(random_bytes(6));
        if (!copy($tmpPath, $tmp)) {
            throw new RuntimeException('Berkas gagal disimpan.');
        }
        chmod($tmp, 0640);
        if (!rename($tmp, $this->path())) {
            if (is_file($tmp)) {
                unlink($tmp);
            }
            throw new RuntimeException('Berkas gagal disimpan.');
        }
    }
}
