<?php
declare(strict_types=1);

/**
 * Membuat satu undangan disetujui untuk uji serbu. Pakai: php tests/concurrency/setup.php ROOT KUOTA "NAMA"
 */

use App\Application;
use App\Service\Invitations;

$root = (string)$argv[1];
$quota = (int)$argv[2];
$name = (string)$argv[3];
require $root . '/vendor/autoload.php';
chdir($root);
$app = new Application($root . '/config');
$app->bootstrap();
$app->pluginBootstrap();
$svc = new Invitations();
$t = $svc->table();
$inv = $t->newInvitation(['name' => $name, 'kind' => $quota > 1 ? 'kelompok' : 'individu', 'quota' => $quota]);
$inv->patch(['code' => $svc->newCode(), 'status' => 'approved', 'source' => 'admin'], ['guard' => false]);
$svc->issueToken($inv);
$t->saveOrFail($inv);
echo $inv->id;
