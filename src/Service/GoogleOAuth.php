<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Http\Client;
use Cake\Http\Session;
use JsonException;
use RuntimeException;

/**
 * Masuk dengan Google (OpenID Connect, alur authorization code + PKCE) khusus akun staf yang sudah terdaftar.
 *
 * - state (anti-CSRF), nonce (anti-replay) dan code_verifier disimpan di sesi, sekali pakai, berlaku 10 menit.
 * - id_token diterima langsung dari endpoint token Google lewat HTTPS (validasi server TLS, OIDC Core 3.1.3.7),
 *   lalu klaim iss/aud/exp/iat/nonce/email_verified divalidasi.
 * - Kredensial dari lingkungan: GOOGLE_CLIENT_ID dan GOOGLE_CLIENT_SECRET (config/.env). Tanpa keduanya, tombol tidak tampil.
 */
final class GoogleOAuth
{
    public const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';
    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    public const CALLBACK_PATH = '/admin/masuk/google/kembali';
    private const SESSION_KEY = 'GoogleOAuth';
    private const TTL = 600;
    private const ISSUERS = ['https://accounts.google.com', 'accounts.google.com'];

    public function __construct(private readonly ?Client $http = null)
    {
    }

    public static function clientId(): string
    {
        return trim((string)env('GOOGLE_CLIENT_ID', ''));
    }

    public static function enabled(): bool
    {
        return self::clientId() !== '' && trim((string)env('GOOGLE_CLIENT_SECRET', '')) !== '';
    }

    public static function redirectUri(): string
    {
        return rtrim((string)env('APP_FULL_BASE_URL', ''), '/') . self::CALLBACK_PATH;
    }

    /** Membuat URL persetujuan Google dan menyimpan state/nonce/verifier di sesi. */
    public function authorizationUrl(Session $session): string
    {
        $state = self::b64(random_bytes(32));
        $nonce = self::b64(random_bytes(32));
        $verifier = self::b64(random_bytes(48));
        $session->write(self::SESSION_KEY, ['state' => $state, 'nonce' => $nonce, 'verifier' => $verifier, 'at' => time()]);

        return self::AUTH_URL . '?' . http_build_query([
            'response_type' => 'code',
            'client_id' => self::clientId(),
            'redirect_uri' => self::redirectUri(),
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'code_challenge' => self::b64(hash('sha256', $verifier, true)),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
            'access_type' => 'online',
        ]);
    }

    /**
     * Memvalidasi kembalinya pengguna dari Google dan menukar kode dengan id_token.
     *
     * @param array<string, mixed> $query
     * @return array{sub:string, email:string, name:string}
     * @throws \RuntimeException pesan aman untuk ditampilkan
     */
    public function complete(array $query, Session $session): array
    {
        $saved = $session->read(self::SESSION_KEY);
        $session->delete(self::SESSION_KEY); // sekali pakai, apa pun hasilnya
        if (isset($query['error'])) {
            throw new RuntimeException('Masuk dengan Google dibatalkan.');
        }
        $state = (string)($query['state'] ?? '');
        $code = (string)($query['code'] ?? '');
        if (
            !is_array($saved) || $state === '' || $code === '' || strlen($code) > 2048
            || !hash_equals((string)($saved['state'] ?? ''), $state)
            || time() - (int)($saved['at'] ?? 0) > self::TTL
        ) {
            throw new RuntimeException('Sesi masuk Google tidak valid atau kedaluwarsa. Silakan coba lagi.');
        }
        $http = $this->http ?? new Client(['timeout' => 10]);
        $res = $http->post(self::TOKEN_URL, [
            'code' => $code,
            'client_id' => self::clientId(),
            'client_secret' => (string)env('GOOGLE_CLIENT_SECRET', ''),
            'redirect_uri' => self::redirectUri(),
            'grant_type' => 'authorization_code',
            'code_verifier' => (string)$saved['verifier'],
        ]);
        if (!$res->isOk()) {
            throw new RuntimeException('Google menolak permintaan masuk. Silakan coba lagi.');
        }
        $body = $res->getJson();
        $idToken = is_array($body) ? (string)($body['id_token'] ?? '') : '';
        $claims = self::decodeJwtPayload($idToken);
        $now = time();
        if (
            !in_array((string)($claims['iss'] ?? ''), self::ISSUERS, true)
            || !self::audienceMatches($claims['aud'] ?? null)
            || (int)($claims['exp'] ?? 0) < $now - 60
            || (int)($claims['iat'] ?? 0) > $now + 300
            || !hash_equals((string)$saved['nonce'], (string)($claims['nonce'] ?? ''))
        ) {
            throw new RuntimeException('Token Google tidak valid. Silakan coba lagi.');
        }
        $email = mb_strtolower(trim((string)($claims['email'] ?? '')));
        $verified = $claims['email_verified'] ?? false;
        if ($email === '' || !($verified === true || $verified === 'true')) {
            throw new RuntimeException('Alamat email akun Google belum terverifikasi.');
        }
        $sub = (string)($claims['sub'] ?? '');
        if ($sub === '' || strlen($sub) > 64) {
            throw new RuntimeException('Token Google tidak valid. Silakan coba lagi.');
        }

        return ['sub' => $sub, 'email' => $email, 'name' => (string)($claims['name'] ?? '')];
    }

    /** @return array<string, mixed> */
    public static function decodeJwtPayload(string $jwt): array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            throw new RuntimeException('Token Google tidak valid. Silakan coba lagi.');
        }
        $json = base64_decode(strtr($parts[1], '-_', '+/'), true);
        try {
            $data = json_decode((string)$json, true, 16, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new RuntimeException('Token Google tidak valid. Silakan coba lagi.');
        }

        return is_array($data) ? $data : [];
    }

    private static function audienceMatches(mixed $aud): bool
    {
        $id = self::clientId();
        if (is_array($aud)) {
            return in_array($id, $aud, true);
        }

        return is_string($aud) && hash_equals($id, $aud);
    }

    private static function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
