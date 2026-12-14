<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Model\Entity\User;
use App\Model\Table\UsersTable;
use App\Service\AuditLogger;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Response;

/** Hanya Super Admin (RequestPolicy). Role/password/status diset eksplisit, tidak pernah dari mass-assignment. */
class UsersController extends AppController
{
    public function index(): void
    {
        $this->set('users', $this->users()->find()->where(['deleted IS' => null])->orderBy(['email' => 'ASC'])->all());
    }

    public function add(): ?Response
    {
        $table = $this->users();
        $user = $table->newEmptyEntity();
        if ($this->request->is('post')) {
            $table->patchEntity($user, $this->request->getData());
            $role = (string)$this->request->getData('role');
            $password = (string)$this->request->getData('password');
            if (!in_array($role, User::ROLES, true)) {
                $user->setError('role', 'Peran tidak valid.');
            }
            if (mb_strlen($password) < UsersTable::MIN_PASSWORD) {
                $user->setError('password', 'Kata sandi minimal ' . UsersTable::MIN_PASSWORD . ' karakter.');
            }
            if (!$user->hasErrors()) {
                $user->set('role', $role);
                $user->set('password_hash', UsersTable::hashPassword($password));
                $user->set('is_active', true);
                if ($table->save($user)) {
                    (new AuditLogger())->log('user.created', $this->actorId(), 'Users', $user->get('id'), ['role' => $role], $this->request->clientIp());
                    $this->Flash->success('Pengguna dibuat.');

                    return $this->redirect('/admin/pengguna');
                }
            }
        }
        $this->set(['user' => $user, 'roles' => User::ROLES]);

        return null;
    }

    public function edit(string $id): ?Response
    {
        $table = $this->users();
        $user = $table->getLive((int)$id);
        if ($this->request->is(['post', 'put'])) {
            $table->patchEntity($user, $this->request->getData());
            $role = (string)$this->request->getData('role');
            if (in_array($role, User::ROLES, true)) {
                $user->set('role', $role);
            }
            if ((int)$this->request->getData('version') !== $user->version) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
                $this->set(['user' => $user, 'roles' => User::ROLES]);

                return null;
            }
            try {
                $table->saveOrFail($user);
                (new AuditLogger())->log('user.updated', $this->actorId(), 'Users', $user->id, ['role' => $user->role], $this->request->clientIp());
                $this->Flash->success('Tersimpan.');

                return $this->redirect('/admin/pengguna');
            } catch (RecordNotFoundException) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
            }
        }
        $this->set(['user' => $user, 'roles' => User::ROLES]);

        return null;
    }

    public function deactivate(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $table = $this->users();
        $user = $table->getLive((int)$id);
        if ($user->id === $this->actorId()) {
            $this->Flash->error('Tidak dapat menonaktifkan akun sendiri.');

            return $this->redirect('/admin/pengguna');
        }
        $table->softDelete($user);
        (new AuditLogger())->log('user.deactivated', $this->actorId(), 'Users', $user->id, [], $this->request->clientIp());
        $this->Flash->success('Pengguna dinonaktifkan.');

        return $this->redirect('/admin/pengguna');
    }

    private function actorId(): int
    {
        return $this->currentUser()->id;
    }
}
