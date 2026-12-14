<?php
declare(strict_types=1);

namespace App\Middleware;

use Authorization\Exception\Exception;
use Authorization\Middleware\UnauthorizedHandler\HandlerInterface;
use Cake\Http\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Tamu yang membuka area /admin diarahkan ke halaman masuk; pengguna yang sudah login tetapi tidak
 * berhak mendapat 403 (exception diteruskan ke penangan galat). Tidak ada pengalihan untuk jalur lain.
 */
final class StaffUnauthorizedHandler implements HandlerInterface
{
    public function handle(Exception $exception, ServerRequestInterface $request, array $options = []): ResponseInterface
    {
        if ($request->getAttribute('identity') === null && str_starts_with($request->getUri()->getPath(), '/admin')) {
            return (new Response())->withStatus(302)->withHeader('Location', '/admin/masuk');
        }

        throw $exception;
    }
}
