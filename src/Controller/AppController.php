<?php
declare(strict_types=1);

namespace App\Controller;

use App\Policy\RequestPolicy;
use Cake\Controller\Controller;
use Cake\Event\EventInterface;

/**
 * @property \Authentication\Controller\Component\AuthenticationComponent $Authentication
 * @property \Authorization\Controller\Component\AuthorizationComponent $Authorization
 */
class AppController extends Controller
{
    public function initialize(): void
    {
        parent::initialize();
        $this->loadComponent('Flash');
        $this->loadComponent('Authentication.Authentication');
        $this->loadComponent('Authorization.Authorization');
    }

    /** Aksi berstatus PUBLIC di RequestPolicy::RULES adalah satu-satunya yang boleh tanpa login. */
    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $prefix = (string)$this->request->getParam('prefix');
        $key = ($prefix !== '' ? $prefix . '/' : '') . $this->getName();
        $action = (string)$this->request->getParam('action');
        if ((RequestPolicy::RULES[$key][$action] ?? null) === RequestPolicy::PUBLIC) {
            $this->Authentication->allowUnauthenticated([$action]);
        }
    }
}
