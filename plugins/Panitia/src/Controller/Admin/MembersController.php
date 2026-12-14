<?php
declare(strict_types=1);

namespace Panitia\Controller\Admin;

use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use App\Service\Clock;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Response;
use Panitia\Model\PanitiaTablesTrait;

/** Super Admin + Admin. Peran dipilih eksplisit (divalidasi terhadap daftar), tidak pernah dari mass-assignment. */
class MembersController extends AppController
{
    use PanitiaTablesTrait;

    public function index(): void
    {
        $this->set(['roles' => $this->roles(), 'byRole' => $this->membersByRole(false)]);
    }

    public function add(): ?Response
    {
        $t = $this->members();
        $m = $t->newEmptyEntity();
        $roles = $this->roles();
        if ($this->request->is('post')) {
            $t->patchEntity($m, $this->request->getData());
            $roleId = (int)$this->request->getData('role_id');
            if (!isset($roles[$roleId])) {
                $m->setError('role_id', 'Peran tidak valid.');
            }
            if (!$m->hasErrors()) {
                $m->set('role_id', $roleId);
                $m->set('sort', (int)$t->find()->where(['role_id' => $roleId])->all()->count() + 1 + 100);
                if ($t->save($m)) {
                    (new AuditLogger())->log('panitia.created', $this->currentUser()->id, 'CommitteeMembers', $m->get('id'), [], $this->request->clientIp());
                    $this->Flash->success('Anggota ditambahkan.');

                    return $this->redirect('/admin/panitia');
                }
            }
        }
        $this->set(['member' => $m, 'roles' => $roles]);

        return null;
    }

    public function edit(string $id): ?Response
    {
        $t = $this->members();
        $m = $t->getLive((int)$id);
        $roles = $this->roles();
        if ($this->request->is(['post', 'put'])) {
            $t->patchEntity($m, $this->request->getData());
            $roleId = (int)$this->request->getData('role_id');
            if (isset($roles[$roleId])) {
                $m->set('role_id', $roleId);
            }
            if ((int)$this->request->getData('version') !== $m->version) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
                $this->set(['member' => $m, 'roles' => $roles]);

                return null;
            }
            try {
                if ($t->save($m)) {
                    (new AuditLogger())->log('panitia.updated', $this->currentUser()->id, 'CommitteeMembers', $m->id, [], $this->request->clientIp());
                    $this->Flash->success('Tersimpan.');

                    return $this->redirect('/admin/panitia');
                }
            } catch (RecordNotFoundException) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
            }
        }
        $this->set(['member' => $m, 'roles' => $roles]);

        return null;
    }

    public function delete(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->members();
        $m = $t->getLive((int)$id);
        $m->set('deleted', Clock::now());
        $m->setAccess('deleted', true);
        $t->saveOrFail($m);
        (new AuditLogger())->log('panitia.deleted', $this->currentUser()->id, 'CommitteeMembers', $m->id, [], $this->request->clientIp());
        $this->Flash->success('Anggota disembunyikan (hapus-lunak).');

        return $this->redirect('/admin/panitia');
    }
}
