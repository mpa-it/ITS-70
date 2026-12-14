<?php
declare(strict_types=1);

namespace Sponsorship\Controller\Admin;

use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Http\Response;
use Sponsorship\Model\Entity\SponsorLead;
use Sponsorship\Model\SponsorTablesTrait;

/** Super Admin + Admin. Data pribadi: setiap pembukaan detail dicatat di audit log. */
class LeadsController extends AppController
{
    use SponsorTablesTrait;

    public function index(): void
    {
        $this->set('leads', $this->leads()->find()->where(['deleted IS' => null])->orderBy(['id' => 'DESC'])->limit(500)->all());
    }

    public function view(string $id): void
    {
        $lead = $this->leads()->getLive((int)$id);
        (new AuditLogger())->log('sponsor.viewed', $this->currentUser()->id, 'SponsorLeads', $lead->id, [], $this->request->clientIp());
        $this->set(['lead' => $lead, 'statuses' => SponsorLead::STATUSES]);
    }

    public function status(string $id): ?Response
    {
        $this->request->allowMethod(['post']);
        $t = $this->leads();
        $lead = $t->getLive((int)$id);
        $new = (string)$this->request->getData('status');
        if (!array_key_exists($new, SponsorLead::STATUSES)) {
            $this->Flash->error('Status tidak valid.');

            return $this->redirect('/admin/sponsor/' . $lead->id);
        }
        if ((int)$this->request->getData('version') !== $lead->version) {
            $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');

            return $this->redirect('/admin/sponsor/' . $lead->id);
        }
        $lead->set('status', $new);
        try {
            $t->saveOrFail($lead);
            (new AuditLogger())->log('sponsor.status', $this->currentUser()->id, 'SponsorLeads', $lead->id, ['status' => $new], $this->request->clientIp());
            $this->Flash->success('Status diperbarui.');
        } catch (RecordNotFoundException) {
            $this->Flash->error('Data telah diubah pengguna lain. Muat ulang halaman.');
        }

        return $this->redirect('/admin/sponsor/' . $lead->id);
    }
}
