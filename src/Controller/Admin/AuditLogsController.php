<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\AuditLogger;

class AuditLogsController extends AppController
{
    public function index(): void
    {
        $logs = $this->fetchTable('AuditLogs')->find()->orderBy(['id' => 'DESC'])->limit(200)->all();
        $this->set(['logs' => $logs, 'brokenAt' => (new AuditLogger())->verifyChain()]);
    }
}
