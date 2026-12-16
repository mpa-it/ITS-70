<?php
/**
 * @var \App\View\AppView $this
 * @var list<\Sponsorship\Model\Entity\Sponsor> $list
 * @var array<int, array{impressions:int, clicks:int}> $stats
 * @var array<string, string> $packages
 * @var array<string, string> $agendas
 */
$this->assign('title', 'Etalase Sponsor');
$live = array_filter($list, static fn($s): bool => $s->published);
$imp = array_sum(array_map(static fn(array $x): int => $x['impressions'], $stats));
$clk = array_sum(array_map(static fn(array $x): int => $x['clicks'], $stats));
?>
<header class="ph">
  <div><p class="ph__crumb"><a href="/admin/sponsor">Sponsorship</a></p><h1>Etalase Sponsor</h1>
  <p class="ph__sub">Sponsor yang sudah sepakat. Diamond &amp; Platinum tampil di beranda dan semua halaman agenda; paket lain di beranda dan agenda yang dipilih, sesuai tabel benefit. Tayangan &amp; klik = 30 hari terakhir, dihitung tanpa data pengunjung. <strong>Sembunyikan</strong> = turun dari situs tetapi tetap tersimpan; <strong>Hapus</strong> = dihapus permanen setelah konfirmasi.</p></div>
  <div class="ph__actions"><a class="btn btn--gold" href="/admin/etalase/baru"><?= $this->Icon->i('plus') ?>Tambah sponsor</a></div>
</header>
<div class="stats">
  <div class="stat"><span class="stat__top">Sponsor tayang<span class="stat__ico"><?= $this->Icon->i('eye') ?></span></span><span class="stat__num"><?= count($live) ?></span><span class="stat__note">dari <?= count($list) ?> di etalase</span></div>
  <div class="stat"><span class="stat__top">Tayangan logo (30 hari)<span class="stat__ico"><?= $this->Icon->i('sparkle') ?></span></span><span class="stat__num"><?= number_format($imp, 0, ',', '.') ?></span><span class="stat__note">halaman publik yang memuat logo</span></div>
  <div class="stat"><span class="stat__top">Klik logo (30 hari)<span class="stat__ico"><?= $this->Icon->i('arrow-up-right') ?></span></span><span class="stat__num"><?= number_format($clk, 0, ',', '.') ?></span><span class="stat__note"><?= $imp > 0 ? number_format($clk * 100 / $imp, 1, ',', '.') . '% dari tayangan' : 'belum ada tayangan' ?></span></div>
  <div class="stat stat--gold"><span class="stat__top">Untuk laporan<span class="stat__ico"><?= $this->Icon->i('file') ?></span></span><span class="stat__num"><?= count($list) ?></span><span class="stat__note">angka tayangan &amp; klik per sponsor ada di tabel</span></div>
</div>
<div class="card card--flush">
<?php if ($list === []) : ?>
  <div class="empty"><?= $this->Icon->i('sparkle') ?><p><strong>Belum ada sponsor di etalase.</strong><br>Tambahkan setelah kerja sama disepakati. Bagian "Sponsor" di situs publik baru muncul bila ada sponsor yang tayang.</p></div>
<?php else : ?>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
    <thead><tr><th>Logo</th><th>Sponsor</th><th>Paket</th><th>Tampil di</th><th>Tayangan</th><th>Klik</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($list as $s) :
        $st = $stats[$s->id] ?? ['impressions' => 0, 'clicks' => 0];
        $where = $s->onAllAgendas() ? 'Beranda + semua agenda' : 'Beranda' . ($s->agendaList() ? ' + ' . implode(', ', array_map(static fn(string $a): string => $agendas[$a] ?? $a, $s->agendaList())) : ''); ?>
      <tr>
        <td><?= $s->logo_file ? '<img class="logo-thumb" src="/uploads/sponsor/' . h($s->logo_file) . '" alt="" width="96" height="48">' : '<span class="muted">–</span>' ?></td>
        <td class="cell-title"><a href="/admin/etalase/<?= (int)$s->id ?>/ubah"><?= h($s->name) ?></a><?= $s->website ? '<span class="cell-sub">' . h((string)parse_url($s->website, PHP_URL_HOST)) . '</span>' : '' ?></td>
        <td><?= h(explode(' · ', $packages[$s->package_slug] ?? $s->package_slug)[0]) ?></td>
        <td class="cell-sub"><?= h($where) ?></td>
        <td class="num-cell"><?= number_format($st['impressions'], 0, ',', '.') ?></td>
        <td class="num-cell"><?= number_format($st['clicks'], 0, ',', '.') ?></td>
        <td><?= $s->published ? '<span class="st st--published">Tayang</span>' : '<span class="st st--todo">Belum tayang</span>' ?></td>
        <td class="rowact"><a class="btn btn--ghost btn--sm" href="/admin/etalase/<?= (int)$s->id ?>/ubah">Ubah</a>
          <?= $this->Form->create(null, ['url' => '/admin/etalase/' . (int)$s->id . '/tayang']) ?><input type="hidden" name="version" value="<?= (int)$s->version ?>"><button class="linkbtn" type="submit"><?= $s->published ? 'Sembunyikan' : 'Tayangkan' ?><span class="visually-hidden"> <?= h($s->name) ?></span></button><?= $this->Form->end() ?>
          <a class="linkbtn linkbtn--danger" href="/admin/etalase/<?= (int)$s->id ?>/hapus"><?= $this->Icon->i('trash') ?>Hapus<span class="visually-hidden"> <?= h($s->name) ?></span></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
<?php endif; ?>
</div>
