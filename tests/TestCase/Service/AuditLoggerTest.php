<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\AuditLogger;
use App\Test\TestCase\AppTestCase;
use Cake\Datasource\ConnectionManager;
use LogicException;

class AuditLoggerTest extends AppTestCase
{
    public function testChainIsIntactAndTamperDetected(): void
    {
        $a = new AuditLogger();
        $a->log('a.one', 1, 'X', 1, ['k' => 'v'], '203.0.113.9');
        $a->log('a.two', 1);
        $a->log('a.three', null, 'Y', 'abc');
        $this->assertNull($a->verifyChain());
        $logs = $this->getTableLocator()->get('AuditLogs')->find()->orderBy(['id' => 'ASC'])->all()->toList();
        $this->assertSame(AuditLogger::GENESIS, $logs[0]->prev_hash);
        $this->assertSame($logs[0]->row_hash, $logs[1]->prev_hash);
        // IP tidak tersimpan mentah
        $this->assertStringNotContainsString('203.0.113.9', json_encode($logs[0]));

        ConnectionManager::get('test')->execute("UPDATE audit_logs SET action = 'diubah' WHERE id = " . (int)$logs[1]->id);
        $this->assertSame((int)$logs[1]->id, $a->verifyChain());
    }

    public function testModelRefusesUpdateAndDelete(): void
    {
        (new AuditLogger())->log('x');
        $t = $this->getTableLocator()->get('AuditLogs');
        $row = $t->find()->firstOrFail();
        $row->action = 'ubah';
        try {
            $t->save($row);
            $this->fail('update harus ditolak');
        } catch (LogicException) {
            $this->assertTrue(true);
        }
        try {
            $t->delete($row);
            $this->fail('delete harus ditolak');
        } catch (LogicException) {
            $this->assertTrue(true);
        }
        $this->assertSame(1, $t->find()->count());
    }
}
