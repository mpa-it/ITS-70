<?php
declare(strict_types=1);

namespace Konten\Controller\Admin;

use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use App\Service\Clock;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Response;
use Konten\Model\Entity\ContentItem;
use Konten\Model\Table\ContentItemsTable;
use LogicException;

/**
 * Super Admin + Admin: lihat/tambah/ubah/sembunyikan. Medkom: lihat dan UBAH saja (RequestPolicy);
 * Medkom tidak dapat menambah atau menghapus.
 */
class ItemsController extends AppController
{
    public function index(): void
    {
        $status = (string)$this->request->getQuery('status', '');
        $q = $this->items()->find()->where(['deleted IS' => null])->orderBy(['scheduled_on' => 'ASC', 'id' => 'ASC']);
        if (array_key_exists($status, ContentItem::STATUSES)) { // daftar putih: nilai lain diabaikan
            $q->where(['status' => $status]);
        } else {
            $status = '';
        }
        $this->set(['items' => $q->all(), 'filter' => $status, 'canManage' => $this->currentUser()->role !== 'medkom']);
    }

    public function add(): ?Response
    {
        $t = $this->items();
        $item = $t->newEmptyEntity();
        if ($this->request->is('post')) {
            $t->patchEntity($item, $this->request->getData());
            if ($t->save($item)) {
                (new AuditLogger())->log('konten.created', $this->currentUser()->id, 'ContentItems', $item->get('id'), [], $this->request->clientIp());
                $this->Flash->success('Konten ditambahkan.');

                return $this->redirect('/admin/konten');
            }
        }
        $this->set('item', $item);

        return null;
    }

    public function edit(string $id): ?Response
    {
        $t = $this->items();
        $item = $t->getLive((int)$id);
        if ($this->request->is(['post', 'put'])) {
            $t->patchEntity($item, $this->request->getData());
            if ((int)$this->request->getData('version') !== $item->version) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
                $this->set('item', $item);

                return null;
            }
            try {
                if ($t->save($item)) {
                    (new AuditLogger())->log('konten.updated', $this->currentUser()->id, 'ContentItems', $item->id, ['status' => $item->status], $this->request->clientIp());
                    $this->Flash->success('Tersimpan.');

                    return $this->redirect('/admin/konten');
                }
            } catch (RecordNotFoundException) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
            }
        }
        $this->set('item', $item);

        return null;
    }

    public function delete(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->items();
        $item = $t->getLive((int)$id);
        $item->set('deleted', Clock::now());
        $item->setAccess('deleted', true);
        $t->saveOrFail($item);
        (new AuditLogger())->log('konten.deleted', $this->currentUser()->id, 'ContentItems', $item->id, [], $this->request->clientIp());
        $this->Flash->success('Konten disembunyikan (hapus-lunak).');

        return $this->redirect('/admin/konten');
    }

    private function items(): ContentItemsTable
    {
        $t = $this->fetchTable('Konten.ContentItems');
        if (!$t instanceof ContentItemsTable) {
            throw new LogicException('ContentItemsTable tidak terdaftar.');
        }

        return $t;
    }
}
