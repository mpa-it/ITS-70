<?php
/**
 * @var \App\View\AppView $this
 * @var list<\Cake\Datasource\EntityInterface> $rows
 * @var bool $smtp
 * @var array<string, int> $counts
 * @var string $status
 * @var string $kind
 * @var int $page
 * @var int $pages
 * @var int $total
 */
use Sponsorship\Controller\Admin\OutboxController;

$this->assign('title', 'Email & Outbox');
$url = static function (array $over) use ($status, $kind): string {
    $x = array_filter(array_merge(['status' => $status, 'jenis' => $kind], $over), static fn($v): bool => $v !== '' && $v !== null);

    return '/admin/outbox' . ($x ? '?' . http_build_query($x) : '');
};
$stCls = ['PENDING' => 'review', 'SENT' => 'published', 'LOGGED' => 'todo', 'FAILED' => 'postponed'];
?>
<header class="ph">
  <div><p class="ph__crumb">Sponsorship</p><h1>Email &amp; Outbox</h1>
  <p class="ph__sub">Semua email dari situs masuk antrean ini lalu dikirim terjadwal oleh <code>outbox_send</code>. Email tidak dapat ditarik kembali; setiap pesan hanya dikirim sekali per penerima.</p></div>
  <div class="ph__actions"><a class="btn btn--gold" href="/admin/outbox/kirim"><?= $this->Icon->i('mail') ?>Tulis email ke calon sponsor</a></div>
</header>
<?php if (!$smtp) : ?>
<div class="flash flash--warning" role="status"><strong>SMTP belum diatur.</strong> Email baru dicatat (status "Dicatat"), belum benar-benar terkirim. Isi <code>EMAIL_TRANSPORT_DEFAULT_URL</code> dan <code>EMAIL_FROM</code> di berkas <code>config/.env</code> server, lalu jadwalkan cron <code>bin/cake.php outbox_send</code> setiap 10 menit.</div>
<?php endif; ?>
<nav class="tabsbar" aria-label="Saring status">
  <a href="<?= h($url(['status' => null, 'hal' => null])) ?>"<?= $status === '' ? ' aria-current="page"' : '' ?>>Semua <span><?= (int)$counts[''] ?></span></a>
<?php foreach (OutboxController::STATUSES as $k => $label) : ?>
  <a href="<?= h($url(['status' => $k, 'hal' => null])) ?>"<?= $status === $k ? ' aria-current="page"' : '' ?>><?= h($label) ?> <span><?= (int)($counts[$k] ?? 0) ?></span></a>
<?php endforeach; ?>
</nav>
<form class="toolbar" method="get" action="/admin/outbox" aria-label="Saring jenis email">
  <input type="hidden" name="status" value="<?= h($status) ?>">
  <label>Jenis <select name="jenis" data-autosubmit><option value="">Semua jenis</option><?php foreach (OutboxController::KINDS as $k => $label) :
        ?><option value="<?= h($k) ?>"<?= $kind === $k ? ' selected' : '' ?>><?= h($label) ?></option><?php
                                                                                         endforeach; ?></select></label>
  <noscript><button class="btn btn--sm" type="submit">Terapkan</button></noscript>
</form>
<div class="card card--flush">
<?php if ($rows === []) : ?>
  <div class="empty"><?= $this->Icon->i('mail') ?><p><strong>Belum ada email pada pilihan ini.</strong></p></div>
<?php else : ?>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
    <thead><tr><th>Dibuat</th><th>Jenis</th><th>Penerima &amp; subjek</th><th>Status</th><th>Percobaan</th><th>Terkirim</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r) :
        $sent = $r->get('sent_at'); ?>
      <tr>
        <td class="nowrap"><?= h($r->get('created')->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) ?></td>
        <td><?= h(OutboxController::KINDS[(string)$r->get('kind')] ?? (string)$r->get('kind')) ?></td>
        <td class="cell-title"><?= h((string)$r->get('to_email')) ?><span class="cell-sub"><?= h((string)$r->get('subject')) ?></span><?= $r->get('last_error') ? '<span class="cell-sub overdue">' . h((string)$r->get('last_error')) . '</span>' : '' ?></td>
        <td><span class="st st--<?= h($stCls[(string)$r->get('status')] ?? 'todo') ?>"><?= h(OutboxController::STATUSES[(string)$r->get('status')] ?? (string)$r->get('status')) ?></span></td>
        <td class="num-cell"><?= (int)$r->get('attempts') ?></td>
        <td class="nowrap"><?= $sent ? h($sent->setTimezone('Asia/Jakarta')->format('d-m-Y H:i')) : '–' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
    <?php if ($pages > 1) : ?>
  <div class="pager"><span><?= (int)$total ?> email · halaman <?= (int)$page ?> dari <?= (int)$pages ?></span><nav aria-label="Halaman">
        <?php for ($p = 1; $p <= $pages; $p++) :
            ?><?= $p === $page ? '<span class="is-cur" aria-current="page">' . $p . '</span>' : '<a href="' . h($url(['hal' => $p])) . '">' . $p . '</a>' ?><?php
        endfor; ?></nav></div>
    <?php endif; ?>
<?php endif; ?>
</div>
