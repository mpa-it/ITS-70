<?php
/**
 * @var \Cake\View\View $this
 * @var iterable<\Cake\Datasource\EntityInterface> $rows
 * @var bool $smtp
 */
$this->assign('title', 'Email & Outbox');
?>
<h1>Kotak keluar e-mail</h1>
<p><?= $smtp ? 'SMTP terkonfigurasi: pesan dikirim oleh cron <code>bin/cake outbox_send</code>.' : 'SMTP belum dikonfigurasi: pesan hanya dicatat (status LOGGED), tidak ada e-mail keluar.' ?></p>
<div class="card"><table><thead><tr><th>#</th><th>Jenis</th><th>Tujuan</th><th>Status</th><th>Percobaan</th><th>Dibuat</th></tr></thead><tbody>
<?php foreach ($rows as $r) : ?>
<tr><td><?= (int)$r->get('id') ?></td><td><?= h($r->get('kind')) ?></td><td><?= h($r->get('to_email')) ?></td><td><code><?= h($r->get('status')) ?></code></td><td><?= (int)$r->get('attempts') ?></td><td><?= h($r->get('created')->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
