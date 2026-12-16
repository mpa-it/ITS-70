<?php
/**
 * @var \App\View\AppView $this
 * @var list<\App\Model\Entity\Checkin> $rows
 * @var int $total
 * @var int $page
 * @var int $pages
 * @var string $res
 */
use App\Model\Entity\Checkin;

$this->assign('title', 'Riwayat pemindaian');
$url = static fn(array $o): string => '/admin/bukber/riwayat?' . http_build_query(array_filter(array_merge(['hasil' => $res], $o), static fn($v): bool => $v !== '' && $v !== null));
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/bukber">Undangan Bukber</a></p><h1>Riwayat pemindaian</h1>
<p class="ph__sub">Semua pindaian dari semua petugas & perangkat, termasuk yang ditolak (QR ganda, kuota penuh, undangan dicabut). Catatan tidak dapat diubah.</p></div></header>
<nav class="tabsbar" aria-label="Saring hasil">
  <a href="/admin/bukber/riwayat"<?= $res === '' ? ' aria-current="page"' : '' ?>>Semua</a>
  <?php foreach (Checkin::RESULTS as $k => $label) :
        ?><a href="<?= h($url(['hasil' => $k, 'hal' => null])) ?>"<?= $res === $k ? ' aria-current="page"' : '' ?>><?= h($label) ?></a><?php
  endforeach; ?>
</nav>
<div class="card card--flush">
<?php if ($rows === []) : ?>
  <div class="empty"><?= $this->Icon->i('list') ?><p><strong>Belum ada pemindaian.</strong></p></div>
<?php else : ?>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
    <thead><tr><th>Waktu (WIB)</th><th>Undangan</th><th>Hasil</th><th>Jumlah</th><th>Petugas</th><th>Perangkat</th><th>Cara</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $c) :
        $inv = $c->get('invitation');
        $u = $c->get('user'); ?>
      <tr>
        <td class="nowrap"><?= h($c->created->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s')) ?></td>
        <td><?= $inv ? '<a href="/admin/bukber/' . (int)$inv->get('id') . '">' . h((string)$inv->get('name')) . '</a><span class="cell-sub">' . h((string)$inv->get('code')) . '</span>' : '<span class="muted">QR tidak dikenal</span>' ?></td>
        <td><span class="scanres scanres--<?= h($c->result) ?>"><?= h(Checkin::RESULTS[$c->result] ?? $c->result) ?></span></td>
        <td class="num-cell"><?= $c->count > 0 ? '+' . (int)$c->count : (int)$c->count ?><?= $c->after_count !== null ? '<span class="cell-sub">jadi ' . (int)$c->after_count . '</span>' : '' ?></td>
        <td><?= $u ? h((string)$u->get('name')) : '–' ?></td>
        <td><?= h((string)$c->device) ?: '–' ?></td>
        <td><?= h($c->method) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="pager"><span><?= (int)$total ?> pindaian<?= $pages > 1 ? ' · halaman ' . (int)$page . ' dari ' . (int)$pages : '' ?></span><?php if ($pages > 1) : ?><nav aria-label="Halaman">
    <?php for ($n = 1; $n <= $pages; $n++) :
        ?><?= $n === $page ? '<span class="is-cur" aria-current="page">' . $n . '</span>' : '<a href="' . h($url(['hal' => $n])) . '">' . $n . '</a>' ?><?php
    endfor; ?></nav><?php endif; ?></div>
<?php endif; ?>
</div>
