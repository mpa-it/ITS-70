<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\AuditLogger;
use App\Service\Settings;
use Cake\Http\Exception\BadRequestException;
use Cake\Http\Exception\ForbiddenException;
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
        $values = [];
        foreach (array_keys(Settings::VALUES) as $name) {
            $values[$name] = (string)$s->get($name, '');
        }
        $this->set(['flags' => $flags, 'values' => $values, 'isSa' => $this->currentUser()->role === 'super_admin']);
    }

    /** Simpan nilai teks (Super Admin). Hanya kunci yang dikenal; nilai dipangkas & dibatasi panjangnya. */
    public function values(): ?Response
    {
        $this->request->allowMethod(['post']);
        $uid = $this->currentUser()->id;
        $s = new Settings();
        $changed = [];
        foreach (array_keys(Settings::VALUES) as $name) {
            $v = $this->request->getData(str_replace('.', '_', $name));
            if (!is_string($v)) {
                continue;
            }
            $v = mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v)), 0, 120);
            if ($v !== (string)$s->get($name, '')) {
                $s->set($name, $v === '' ? null : $v, $uid);
                $changed[] = $name;
            }
        }
        (new AuditLogger())->log('setting.changed', $uid, 'Settings', null, ['kunci' => $changed], $this->request->clientIp());
        $this->Flash->success($changed ? 'Pengaturan tersimpan.' : 'Tidak ada perubahan.');

        return $this->redirect('/admin/pengaturan');
    }

    public function toggle(): ?Response
    {
        $this->request->allowMethod(['post']);
        $name = (string)$this->request->getData('flag');
        $on = (string)$this->request->getData('value') === '1';
        if (!array_key_exists($name, Settings::FLAGS)) {
            throw new BadRequestException('Bendera tidak dikenal.');
        }
        if (in_array($name, Settings::SUPER_ADMIN_FLAGS, true) && $this->currentUser()->role !== 'super_admin') {
            throw new ForbiddenException('Hanya Super Admin yang dapat mengubah pengaturan ini.');
        }
        $uid = $this->currentUser()->id;
        (new Settings())->setFlag($name, $on, $uid);
        (new AuditLogger())->log('flag.changed', $uid, 'Settings', $name, ['value' => $on], $this->request->clientIp());
        $this->Flash->success(Settings::FLAG_INFO[$name][0] . ($on ? ' dinyalakan.' : ' dimatikan.'));

        return $this->redirect('/admin/pengaturan');
    }
}
