<?php
declare(strict_types=1);

namespace App\Controller;

use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use Cake\Http\Response;
use Throwable;

/** /health: tanpa data sensitif; hanya status aplikasi dan basis data (200/503). */
class HealthController extends AppController
{
    public function index(): Response
    {
        $dbOk = true;
        try {
            $conn = ConnectionManager::get('default');
            if ($conn instanceof Connection) {
                $conn->execute('SELECT 1')->fetchAll();
            } else {
                $dbOk = false;
            }
        } catch (Throwable) {
            $dbOk = false;
        }

        return $this->response->withStatus($dbOk ? 200 : 503)
            ->withType('application/json')
            ->withHeader('Cache-Control', 'no-store')
            ->withStringBody((string)json_encode(['status' => $dbOk ? 'ok' : 'degraded', 'db' => $dbOk ? 'ok' : 'error']));
    }
}
