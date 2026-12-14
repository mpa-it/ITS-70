<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\AuditLogger;
use App\Service\Settings;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Response;

class SettingsController extends AppController
{
    public function index(): void
    {
        $s = new Settings();
        $flags = [];
        foreach (array_keys(Settings::FLAGS) as $name) {
            $flags[$name] = $s->flag($name);
        }
        $this->set('flags', $flags);
    }

    public function toggle(): ?Response
    {
        $this->request->allowMethod(['post']);
        $name = (string)$this->request->getData('flag');
        $on = (string)$this->request->getData('value') === '1';
        if (!array_key_exists($name, Settings::FLAGS)) {
            throw new BadRequestException('Bendera tidak dikenal.');
        }
        $uid = $this->currentUser()->id;
        (new Settings())->setFlag($name, $on, $uid);
        (new AuditLogger())->log('flag.changed', $uid, 'Settings', $name, ['value' => $on], $this->request->clientIp());
        $this->Flash->success('Bendera fitur diperbarui.');

        return $this->redirect('/admin/pengaturan');
    }
}
