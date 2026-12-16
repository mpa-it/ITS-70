<?php
/**
 * @var \App\View\AppView $this
 * @var list<\Cake\Datasource\EntityInterface> $logs
 * @var int|null $brokenAt
 * @var array<string, string> $groups
 * @var array<int, string> $names
 * @var array<string, string> $labels
 * @var string $aksi
 * @var int $pengguna
 * @var string $dari
 * @var int $page
 * @var int $pages
 * @var int $total
 */
$this->assign('title', 'Audit Log');
$url = static function (array $over) use ($aksi, $pengguna, $dari): string {
    $x = array_filter(array_merge(['aksi' => $aksi, 'pengguna' => $pengguna ?: null, 'dari' => $dari], $over), static fn($v): bool => $v !== '' && $v !== null);

    return '/admin/audit' . ($x ? '?' . http_build_query($x) : '');
};
?>
<header class="ph"><div><p class="ph__crumb">Sistem</p><h1>Audit Log</h1>
<p class="ph__sub">Jejak aktivitas yang tidak dapat diubah: setiap baris terkunci ke baris sebelumnya dengan hash, sehingga perubahan langsung di basis data terdeteksi. Alamat IP hanya disimpan sebagai sidik satu arah.</p></div></header>
<?php if ($brokenAt !== null) : ?>
<div class="flash flash--error" role="alert"><strong>Rantai hash putus pada baris #<?= (int)$brokenAt ?>.</strong> Kemungkinan ada perubahan langsung di basis data. Laporkan ke pengelola server.</div>
<?php else : ?>
<div class="flash flash--success" role="status"><strong>Rantai hash utuh.</strong> Tidak ada tanda perubahan pada log.</div>
<?php endif; ?>
<form class="toolbar" method="get" action="/admin/audit" aria-label="Saring audit log">
  <label>Aksi <select name="aksi"><option value="">Semua aksi</option><?php foreach ($groups as $k => $n) :
        ?><option value="<?= h($k) ?>"<?= $aksi === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php
                                          endforeach; ?></select></label>
  <label>Pengguna <select name="pengguna"><option value="">Semua</option><?php foreach ($names as $id => $n) :
        ?><option value="<?= (int)$id ?>"<?= $pengguna === $id ? ' selected' : '' ?>><?= h($n) ?></option><?php
                                                endforeach; ?></select></label>
  <label>Sejak <input type="date" name="dari" value="<?= h($dari) ?>"></label>
  <button class="btn" type="submit"><?= $this->Icon->i('filter') ?>Terapkan</button>
  <?php if ($aksi !== '' || $pengguna > 0 || $dari !== '') :
        ?><a class="toolbar__reset" href="/admin/audit">Hapus filter</a><?php
  endif; ?>
</form>
<div class="card card--flush">
<?php if ($logs === []) : ?>
  <div class="empty"><?= $this->Icon->i('shield') ?><p><strong>Tidak ada aktivitas pada pilihan ini.</strong></p></div>
<?php else : ?>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
    <thead><tr><th>#</th><th>Waktu (WIB)</th><th>Aktivitas</th><th>Pengguna</th><th>Objek &amp; rincian</th></tr></thead>
    <tbody>
    <?php foreach ($logs as $l) :
        $ctx = json_decode((string)$l->get('context'), true);
        $ctxText = is_array($ctx) && $ctx !== [] ? implode(' · ', array_map(static fn($k, $v): string => $k . ': ' . (is_scalar($v) ? (is_bool($v) ? ($v ? 'ya' : 'tidak') : (string)$v) : json_encode($v, JSON_UNESCAPED_UNICODE)), array_keys($ctx), $ctx)) : ''; ?>
      <tr>
        <td class="num-cell"><?= (int)$l->get('id') ?></td>
        <td class="nowrap"><?= h($l->get('created')->setTimezone('Asia/Jakarta')->format('d-m-Y H:i:s')) ?></td>
        <td class="cell-title"><?= h($labels[(string)$l->get('action')] ?? (string)$l->get('action')) ?><span class="cell-sub"><code><?= h((string)$l->get('action')) ?></code></span></td>
        <td><?= $l->get('user_id') ? h($names[(int)$l->get('user_id')] ?? '#' . (int)$l->get('user_id')) : '<span class="muted">Sistem / pengunjung</span>' ?></td>
        <td class="cell-sub"><?= h(trim((string)$l->get('entity') . ' ' . (string)$l->get('entity_id'))) ?><?= $ctxText !== '' ? '<br>' . h(mb_substr($ctxText, 0, 160)) : '' ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="pager"><span><?= (int)$total ?> aktivitas · halaman <?= (int)$page ?> dari <?= (int)$pages ?></span><?php if ($pages > 1) : ?><nav aria-label="Halaman">
    <?php if ($page > 1) :
        ?><a href="<?= h($url(['hal' => $page - 1])) ?>">‹</a><?php
    endif; ?>
    <?php for ($p = max(1, $page - 3); $p <= min($pages, $page + 3); $p++) :
        ?><?= $p === $page ? '<span class="is-cur" aria-current="page">' . $p . '</span>' : '<a href="' . h($url(['hal' => $p])) . '">' . $p . '</a>' ?><?php
    endfor; ?>
    <?php if ($page < $pages) :
        ?><a href="<?= h($url(['hal' => $page + 1])) ?>">›</a><?php
    endif; ?></nav><?php endif; ?></div>
<?php endif; ?>
</div>
