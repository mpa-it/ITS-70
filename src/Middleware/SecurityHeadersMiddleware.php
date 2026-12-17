<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Site;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Header keamanan + CSP ketat berbasis nonce (tanpa 'unsafe-inline'). Nonce baru per permintaan,
 * tersedia lewat atribut request "cspNonce" untuk <script nonce>.
 */
final class SecurityHeadersMiddleware implements MiddlewareInterface
{
    public const CAMERA_PATH = '/admin/bukber/pindai';

    public function __construct(private bool $hsts = true)
    {
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $nonce = rtrim(strtr(base64_encode(random_bytes(18)), '+/', '-_'), '=');
        $response = $handler->handle($request->withAttribute('cspNonce', $nonce));

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "style-src 'self'",
            "img-src 'self' data:",
            "font-src 'self'",
            "media-src 'self'",
            "connect-src 'self'",
            // Hanya peta Google Maps di bagian Lokasi beranda yang boleh dimuat sebagai bingkai.
            'frame-src https://www.google.com https://maps.google.com',
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
        $response = $response
            ->withHeader('Content-Security-Policy', $csp)
            ->withHeader('X-Content-Type-Options', 'nosniff')
            ->withHeader('X-Frame-Options', 'DENY')
            // Halaman bertoken (undangan) dapat memperketat menjadi no-referrer; jangan ditimpa.
            ->withHeader(
                'Referrer-Policy',
                $response->hasHeader('Referrer-Policy') ? $response->getHeaderLine('Referrer-Policy') : 'strict-origin-when-cross-origin',
            )
            // Kamera hanya diizinkan (untuk situs ini sendiri) di halaman pemindai QR Civil Bukber.
            ->withHeader(
                'Permissions-Policy',
                ($request->getUri()->getPath() === self::CAMERA_PATH ? 'camera=(self)' : 'camera=()') . ', microphone=(), geolocation=(), payment=(), usb=()',
            )
            ->withHeader('Cross-Origin-Opener-Policy', 'same-origin');
        if ($this->hsts && $request->getUri()->getScheme() === 'https') {
            $response = $response->withHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if (Site::isStaging()) {
            $response = $response->withHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        return $response;
    }
}
