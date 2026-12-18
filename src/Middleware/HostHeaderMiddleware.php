<?php
declare(strict_types=1);

namespace App\Middleware;

use Cake\Core\Configure;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\InternalErrorException;
use Cake\Http\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Middleware to validate Host header and prevent Host Header Injection attacks.
 *
 * In production, this middleware ensures that App.fullBaseUrl is configured
 * and validates incoming Host headers against it. This prevents attackers
 * from manipulating password reset links and other security-critical URLs.
 *
 * @see https://owasp.org/www-project-web-security-testing-guide/latest/4-Web_Application_Security_Testing/07-Input_Validation_Testing/17-Testing_for_Host_Header_Injection
 */
class HostHeaderMiddleware implements MiddlewareInterface
{
    /**
     * Process the request and validate the Host header.
     *
     * @param \Psr\Http\Message\ServerRequestInterface $request The request.
     * @param \Psr\Http\Server\RequestHandlerInterface $handler The request handler.
     * @return \Psr\Http\Message\ResponseInterface A response.
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (Configure::read('debug')) {
            return $handler->handle($request);
        }

        $fullBaseUrl = Configure::read('App.fullBaseUrl');
        if (!$fullBaseUrl) {
            throw new InternalErrorException(
                'SECURITY: App.fullBaseUrl is not configured. ' .
                'This is required in production to prevent Host Header Injection attacks. ' .
                'Set APP_FULL_BASE_URL environment variable or configure App.fullBaseUrl in config/app.php',
            );
        }

        $configuredHost = parse_url($fullBaseUrl, PHP_URL_HOST);
        $requestHost = $request->getUri()->getHost();

        if ($configuredHost && $requestHost && strtolower($configuredHost) !== strtolower($requestHost)) {
            $redirect = $this->canonicalRedirect(strtolower($requestHost), strtolower($configuredHost), (string)$fullBaseUrl, $request);
            if ($redirect !== null) {
                return $redirect;
            }

            throw new BadRequestException(
                'Invalid Host header. Request host does not match configured application host.',
            );
        }

        return $handler->handle($request);
    }

    /**
     * Alihkan host yang sah-tapi-bukan-kanonik ke alamat kanonik; host lain tetap ditolak (400).
     * Hanya dua jenis host: varian tanpa "www." dari host kanonik (301, permanen) dan host pada daftar
     * APP_ALIAS_HOSTS, mis. staging lama (302, sementara). Tujuan SELALU APP_FULL_BASE_URL + path + query;
     * tidak ada bagian dari header Host yang dipakai membentuk tujuan, jadi bukan open redirect.
     */
    private function canonicalRedirect(string $requestHost, string $configuredHost, string $fullBaseUrl, ServerRequestInterface $request): ?Response
    {
        $status = null;
        if (str_starts_with($configuredHost, 'www.') && $requestHost === substr($configuredHost, 4)) {
            $status = 301;
        } else {
            $aliases = array_filter(array_map(
                static fn(string $h): string => strtolower(trim($h)),
                explode(',', (string)env('APP_ALIAS_HOSTS', '')),
            ));
            if (in_array($requestHost, $aliases, true)) {
                $status = 302;
            }
        }
        if ($status === null) {
            return null;
        }
        $uri = $request->getUri();
        $path = $uri->getPath();
        $target = rtrim($fullBaseUrl, '/') . ($path === '' || $path[0] !== '/' ? '/' . $path : $path)
            . ($uri->getQuery() !== '' ? '?' . $uri->getQuery() : '');

        return (new Response(['status' => $status]))->withHeader('Location', $target)->withHeader('Cache-Control', 'no-store');
    }
}
