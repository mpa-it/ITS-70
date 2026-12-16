<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Controller\AppController as BaseController;
use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use Cake\Event\EventInterface;
use Cake\Http\Exception\ForbiddenException;
use LogicException;

/** Dasar semua controller admin: layout admin, tanpa cache. Otorisasi lewat RequestPolicy (deny-by-default). */
abstract class AppController extends BaseController
{
    protected function currentUser(): User
    {
        $user = $this->Authentication->getIdentity()?->getOriginalData();
        if (!$user instanceof User) {
            throw new ForbiddenException();
        }

        return $user;
    }

    protected function users(): UsersTable
    {
        $t = $this->fetchTable('Users');
        if (!$t instanceof UsersTable) {
            throw new LogicException('UsersTable tidak terdaftar.');
        }

        return $t;
    }

    /** @param \Cake\Event\EventInterface<\Cake\Controller\Controller> $event */
    public function beforeRender(EventInterface $event): void
    {
        parent::beforeRender($event);
        if (!in_array($this->viewBuilder()->getLayout(), ['admin_bare', 'scanner'], true)) {
            $this->viewBuilder()->setLayout('admin');
        }
        $this->setResponse($this->response->withHeader('Cache-Control', 'no-store'));
    }
}
