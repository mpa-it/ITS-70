<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Model\Entity\User;
use App\Service\Settings;
use Cake\Http\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Peran yang wajib 2FA tidak boleh menyentuh halaman admin apa pun (selain halaman 2FA dan keluar)
 * sebelum sesi ditandai terverifikasi. Berjalan setelah Authentication, sebelum Authorization.
 * Hanya berlaku bila saklar "feature.two_factor" menyala (bawaan: mati).
 */
final class TwoFactorMiddleware implements MiddlewareInterface
{
    public const SESSION_KEY = 'Auth2fa.verified';
    private const ALLOWED = ['/admin/2fa', '/admin/keluar'];

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $identity = $request->getAttribute('identity');
        $path = $request->getUri()->getPath();
        if ($identity !== null && str_starts_with($path, '/admin') && !in_array($path, self::ALLOWED, true)) {
            $user = $identity->getOriginalData();
            /** @var \Cake\Http\Session $session */
            $session = $request->getAttribute('session');
            if (
                $user instanceof User && $user->requiresTwoFactor()
                && $session->read(self::SESSION_KEY) !== $user->id && Settings::twoFactorOn()
            ) {
                return (new Response())->withStatus(302)->withHeader('Location', '/admin/2fa');
            }
        }

        return $handler->handle($request);
    }
}
