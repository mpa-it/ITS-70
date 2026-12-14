<?php
declare(strict_types=1);

namespace IdentitasLogo\Controller\Admin;

use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use App\Service\Settings;
use Cake\Http\Response;
use IdentitasLogo\LogoContent;

/** Super Admin + Admin. Teks makna/pemenang diisi setelah disetujui panitia; tidak ada teks bawaan yang dikarang. */
class ContentController extends AppController
{
    public function edit(): ?Response
    {
        $s = new Settings();
        $values = [];
        foreach (array_keys(LogoContent::MAX) as $k) {
            $values[$k] = (string)$s->get($k, '');
        }
        $errors = [];
        if ($this->request->is('post')) {
            foreach (LogoContent::MAX as $k => $max) {
                $v = trim((string)$this->request->getData(str_replace('.', '_', $k)));
                if (mb_strlen($v) > $max) {
                    $errors[] = 'Teks terlalu panjang (maks. ' . $max . ' karakter).';
                }
                $values[$k] = $v;
            }
            if ($errors === []) {
                foreach ($values as $k => $v) {
                    $s->set($k, $v === '' ? null : $v, $this->currentUser()->id);
                }
                (new AuditLogger())->log('logo.content', $this->currentUser()->id, 'Settings', 'logo', [], $this->request->clientIp());
                $this->Flash->success('Tersimpan.');

                return $this->redirect('/admin/identitas-logo');
            }
        }
        $this->set([
            'values' => $values, 'errors' => $errors,
            'winnerOn' => $s->flag('feature.logo_winner'), 'rulesOn' => $s->flag('feature.logo_rules'),
        ]);

        return null;
    }
}
