<?php
declare(strict_types=1);

namespace Sponsorship\Controller\Admin;

use App\Controller\Admin\AppController;
use App\Service\OutboxSender;

/** Kotak keluar e-mail (hanya baca): status pengiriman. Isi pesan memuat data pribadi, jadi hanya Super Admin + Admin. */
class OutboxController extends AppController
{
    public function index(): void
    {
        $rows = $this->fetchTable('EmailOutbox')->find()->orderBy(['id' => 'DESC'])->limit(200)->all();
        $this->set(['rows' => $rows, 'smtp' => OutboxSender::isConfigured()]);
    }
}
