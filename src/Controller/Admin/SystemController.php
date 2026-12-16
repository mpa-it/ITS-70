<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\SystemInfo;

/** Info Sistem (Super Admin, hanya baca): memastikan versi PHP web & ekstensi setelah perubahan di hPanel. */
class SystemController extends AppController
{
    public function index(): void
    {
        $info = new SystemInfo();
        $this->response = $this->response->withHeader('Cache-Control', 'no-store');
        $this->set([
            'php' => $info->php(),
            'extensions' => $info->extensions(),
            'limits' => $info->limits(),
            'db' => $info->database(),
            'migrations' => $info->migrations(),
            'writable' => $info->writable(),
        ]);
    }
}
