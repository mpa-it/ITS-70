<?php
declare(strict_types=1);

namespace App;

use App\Middleware\HostHeaderMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Middleware\StaffUnauthorizedHandler;
use App\Middleware\TwoFactorMiddleware;
use App\Policy\RequestPolicy;
use Authentication\AuthenticationService;
use Authentication\AuthenticationServiceInterface;
use Authentication\AuthenticationServiceProviderInterface;
use Authentication\Middleware\AuthenticationMiddleware;
use Authorization\AuthorizationService;
use Authorization\AuthorizationServiceInterface;
use Authorization\AuthorizationServiceProviderInterface;
use Authorization\Middleware\AuthorizationMiddleware;
use Authorization\Middleware\RequestAuthorizationMiddleware;
use Authorization\Policy\MapResolver;
use Cake\Core\Configure;
use Cake\Datasource\FactoryLocator;
use Cake\Error\Middleware\ErrorHandlerMiddleware;
use Cake\Http\BaseApplication;
use Cake\Http\Middleware\BodyParserMiddleware;
use Cake\Http\Middleware\CsrfProtectionMiddleware;
use Cake\Http\MiddlewareQueue;
use Cake\Http\ServerRequest;
use Cake\ORM\Locator\TableLocator;
use Cake\Routing\Middleware\AssetMiddleware;
use Cake\Routing\Middleware\RoutingMiddleware;
use Psr\Http\Message\ServerRequestInterface;

class Application extends BaseApplication implements AuthenticationServiceProviderInterface, AuthorizationServiceProviderInterface
{
    public function bootstrap(): void
    {
        parent::bootstrap();
        $this->addPlugin('Authentication');
        $this->addPlugin('Authorization');
        $this->addPlugin('Agenda');
        $this->addPlugin('Sponsorship');
        $this->addPlugin('Panitia');
        $this->addPlugin('Konten');
        $this->addPlugin('IdentitasLogo');
        FactoryLocator::add('Table', (new TableLocator())->allowFallbackClass(false));
    }

    public function middleware(MiddlewareQueue $middlewareQueue): MiddlewareQueue
    {
        $middlewareQueue
            // Terluar: halaman galat (404/403/500) pun mendapat header keamanan + CSP.
            ->add(new SecurityHeadersMiddleware(!Configure::read('debug')))
            ->add(new ErrorHandlerMiddleware(Configure::read('Error'), $this))
            ->add(new HostHeaderMiddleware())
            ->add(new AssetMiddleware(['cacheTime' => Configure::read('Asset.cacheTime')]))
            ->add(new RoutingMiddleware($this))
            ->add(new BodyParserMiddleware())
            ->add(new CsrfProtectionMiddleware([
                'httponly' => true,
                'secure' => !Configure::read('debug'),
                'samesite' => 'Lax',
            ]))
            ->add(new AuthenticationMiddleware($this))
            ->add(new TwoFactorMiddleware())
            ->add(new AuthorizationMiddleware($this, [
                'unauthorizedHandler' => ['className' => StaffUnauthorizedHandler::class],
                'requireAuthorizationCheck' => true,
            ]))
            ->add(new RequestAuthorizationMiddleware());

        return $middlewareQueue;
    }

    public function getAuthenticationService(ServerRequestInterface $request): AuthenticationServiceInterface
    {
        $service = new AuthenticationService([
            'unauthenticatedRedirect' => '/admin/masuk',
            'queryParam' => null,
        ]);
        // Kredensial diperiksa di AuthController (agar throttle jalan lebih dulu); di sini hanya sesi.
        $service->loadAuthenticator('Authentication.Session', [
            'sessionKey' => 'Auth.user',
            'identifier' => [
                'className' => 'Authentication.Password',
                'resolver' => ['className' => 'Authentication.Orm', 'userModel' => 'Users', 'finder' => 'active'],
            ],
        ]);

        return $service;
    }

    public function getAuthorizationService(ServerRequestInterface $request): AuthorizationServiceInterface
    {
        return new AuthorizationService(new MapResolver([ServerRequest::class => RequestPolicy::class]));
    }
}
