<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use RuntimeException;

/**
 * Enkripsi rahasia di basis data (mis. secret TOTP) dengan libsodium secretbox.
 * Kunci diturunkan dari APP_ENC_KEY (env) atau, jika kosong, dari Security.salt.
 */
final class SecretBox
{
    private string $key;

    public function __construct(?string $material = null)
    {
        $material ??= (string)(env('APP_ENC_KEY') ?: Configure::read('Security.salt'));
        if (strlen($material) < 32) {
            throw new RuntimeException('Kunci enkripsi terlalu pendek (minimal 32 karakter).');
        }
        $this->key = sodium_crypto_generichash('its70-secretbox|' . $material, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES);
    }

    public function seal(string $plain): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, $this->key));
    }

    public function open(string $sealed): ?string
    {
        $raw = base64_decode($sealed, true);
        if ($raw === false || strlen($raw) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            return null;
        }
        $nonce = substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, $this->key);

        return $plain === false ? null : $plain;
    }
}
