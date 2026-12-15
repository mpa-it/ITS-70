<?php
/**
 * Konfirmasi hapus permanen sponsor (tanpa JS pun aman: nama harus diketik ulang).
 * @var \App\View\AppView $this
 * @var \Sponsorship\Model\Entity\Sponsor $s
 * @var array{impressions:int, clicks:int} $stat
 * @var array<string, string> $packages
 * @var array<string, string> $agendas
 */
$this->assign('title', 'Hapus sponsor');
$where = $s->onAllAgendas() ? 'Beranda + semua halaman agenda' : 'Beranda' . ($s->agendaList() ? ' + ' . implode(', ', array_map(static fn(string $a): string => $agendas[$a] ?? $a, $s->agendaList())) : '');
?>
<header class="ph">
  <div><p class="ph__crumb"><a href="/admin/etalase">Etalase Sponsor</a> · <?= h($s->name) ?></p><h1>Hapus sponsor permanen</h1>
  <p class="ph__sub">Tindakan ini tidak dapat dibatalkan. Bila hanya ingin menurunkan sementara dari situs, gunakan <strong>Sembunyikan</strong> di daftar etalase.</p></div>
</header>
<div class="card danger-card">
  <div class="danger-card__who">
    <?= $s->logo_file ? '<img class="logo-preview" src="/uploads/sponsor/' . h($s->logo_file) . '" alt="Logo ' . h($s->name) . '" width="220" height="110">' : '<span class="danger-card__ico">' . $this->Icon->i('handshake') . '</span>' ?>
    <dl class="kv">
      <div><dt>Sponsor</dt><dd><?= h($s->name) ?></dd></div>
      <div><dt>Paket</dt><dd><?= h(explode(' · ', $packages[$s->package_slug] ?? $s->package_slug)[0]) ?></dd></div>
      <div><dt>Status</dt><dd><?= $s->published ? '<span class="st st--published">Tayang</span>' : '<span class="st st--todo">Belum tayang</span>' ?></dd></div>
      <div><dt>Tampil di</dt><dd><?= h($where) ?></dd></div>
      <div><dt>Catatan tayangan</dt><dd><?= number_format($stat['impressions'], 0, ',', '.') ?> tayangan · <?= number_format($stat['clicks'], 0, ',', '.') ?> klik</dd></div>
    </dl>
  </div>
  <div class="note note--danger"><?= $this->Icon->i('alert') ?><div><strong>Yang akan terhapus:</strong> data sponsor ini, statistik tayangan &amp; klik, serta berkas logonya. Logo langsung hilang dari beranda dan halaman agenda. Ringkasan (nama, paket, angka tayangan) tetap tercatat di Log Audit. Data calon sponsor (pipeline) tidak ikut terhapus.</div></div>
  <?= $this->Form->create(null, ['url' => '/admin/etalase/' . (int)$s->id . '/hapus', 'class' => 'danger-form']) ?>
    <input type="hidden" name="version" value="<?= (int)$s->version ?>">
    <div class="field"><label for="f-konf">Ketik <strong><?= h($s->name) ?></strong> untuk mengonfirmasi</label>
      <input id="f-konf" name="konfirmasi" type="text" required autocomplete="off" spellcheck="false" maxlength="160"></div>
    <div class="danger-form__actions"><a class="btn btn--ghost" href="/admin/etalase">Batal</a><button class="btn btn--danger" type="submit"><?= $this->Icon->i('trash') ?>Hapus permanen</button></div>
  <?= $this->Form->end() ?>
</div>
