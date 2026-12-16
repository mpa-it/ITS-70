<?php
declare(strict_types=1);

/**
 * Satu "petugas": bootstrap aplikasi, lalu kirim N pindaian ke undangan yang sama secepat mungkin.
 * Pakai: php tests/concurrency/worker.php ROOT INVITATION_ID ATTEMPTS unique|same WORKER_NO
 */

use App\Application;
use App\Service\Invitations;

$root = (string)$argv[1];
$id = (int)$argv[2];
$attempts = (int)$argv[3];
$mode = (string)$argv[4];
$worker = (int)$argv[5];
require $root . '/vendor/autoload.php';
chdir($root);
$app = new Application($root . '/config');
$app->bootstrap();
$app->pluginBootstrap();
$svc = new Invitations();
$out = [];
for ($i = 0; $i < $attempts; $i++) {
    $rid = $mode === 'same' ? 'retry-same-request-id' : sprintf('w%02d-%03d-%s', $worker, $i, bin2hex(random_bytes(4)));
    try {
        $r = $svc->checkIn($id, 1, null, $rid, 'Gerbang ' . $worker);
        $out[] = $r['result'] . ($r['duplicate'] ? '*' : '');
    } catch (Throwable $e) {
        $out[] = 'ERR:' . get_class($e) . ':' . substr($e->getMessage(), 0, 80);
    }
}
echo implode(' ', $out), "\n";
