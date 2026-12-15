<?php
declare(strict_types=1);

namespace Agenda\Controller\Admin;

use Agenda\Model\AgendaTablesTrait;
use Agenda\Model\Entity\Agenda;
use Agenda\Service\AgendaTimeline;
use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use App\Service\Clock;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Response;
use Cake\I18n\Date;

/** Super Admin + Admin. Slug dan urutan tidak dapat diubah dari form (menjaga URL & tautan lama). */
class AgendasController extends AppController
{
    use AgendaTablesTrait;

    public function index(): void
    {
        $list = [];
        foreach ($this->agendas()->find()->where(['deleted IS' => null])->orderBy(['starts_on' => 'ASC', 'seq' => 'ASC'])->all() as $a) {
            if ($a instanceof Agenda) {
                $list[] = $a;
            }
        }
        $today = new Date(Clock::now()->setTimezone('Asia/Jakarta')->format('Y-m-d'));
        $this->set(['agendas' => $list, 'states' => AgendaTimeline::states(array_values(array_filter($list, static fn($a): bool => (bool)$a->published)), $today), 'labels' => AgendaTimeline::LABEL]);
    }

    public function edit(string $id): ?Response
    {
        $t = $this->agendas();
        $agenda = $t->getLive((int)$id);
        if ($this->request->is(['post', 'put'])) {
            $t->patchEntity($agenda, $this->request->getData());
            if ((int)$this->request->getData('version') !== $agenda->version) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
                $this->set('agenda', $agenda);

                return null;
            }
            try {
                if ($t->save($agenda)) {
                    (new AuditLogger())->log('agenda.updated', $this->currentUser()->id, 'Agendas', $agenda->id, ['slug' => $agenda->slug], $this->request->clientIp());
                    $this->Flash->success('Agenda tersimpan.');

                    return $this->redirect('/admin/agenda');
                }
            } catch (RecordNotFoundException) {
                $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
            }
        }
        $this->set('agenda', $agenda);

        return null;
    }

    public function delete(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->agendas();
        $agenda = $t->getLive((int)$id);
        $agenda->set('deleted', Clock::now());
        $agenda->setAccess('deleted', true);
        $t->saveOrFail($agenda);
        (new AuditLogger())->log('agenda.deleted', $this->currentUser()->id, 'Agendas', $agenda->id, ['slug' => $agenda->slug], $this->request->clientIp());
        $this->Flash->success('Agenda disembunyikan (hapus-lunak).');

        return $this->redirect('/admin/agenda');
    }
}
