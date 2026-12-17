<?php
/**
 * @var \App\View\AppView $this
 * @var array<string,string> $values
 * @var list<string> $errors
 * @var bool $winnerOn
 * @var bool $rulesOn
 */
use IdentitasLogo\LogoContent;

$this->assign('title', 'Identitas Logo');
?>
<header class="ph"><div><p class="ph__crumb">Media &amp; Konten</p><h1>Identitas Logo</h1>
<p class="ph__sub">Teks di bawah tampil di halaman publik Identitas Logo. Makna logo dan makna elemen 1–4 sudah diisi awal dengan teks resmi dari dokumen desainer "The Connecting Span"; ubah hanya bila ada revisi resmi dari panitia.</p></div>
<div class="ph__actions"><a class="btn btn--ghost" href="/identitas-logo" rel="noopener"><?= $this->Icon->i('eye') ?>Lihat halaman</a></div></header>
<?php if ($errors !== []) : ?>
<div class="flash flash--error" role="alert"><ul><?php foreach ($errors as $e) :
    ?><li><?= h($e) ?></li><?php
                                                 endforeach; ?></ul></div>
<?php endif; ?>
<div class="card">
<?= $this->Form->create(null, ['url' => '/admin/identitas-logo']) ?>
<section class="fsec">
  <div class="fsec__intro"><h2>Makna logo</h2><p>Penjelasan resmi "The Connecting Span". Pisahkan paragraf dengan baris kosong.</p></div>
  <div class="fgrid"><div class="field full"><label for="logo_meaning">Makna logo</label><textarea id="logo_meaning" name="logo_meaning" rows="8" maxlength="4000"><?= h($values['logo.meaning']) ?></textarea><span class="hint">Maks. 4.000 karakter.</span></div></div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Makna tiap elemen</h2><p>Tampil di bagian "Anatomi logo" pada nomor elemen yang sama. Kosongkan bila belum ada penjelasan resmi; pengunjung hanya melihat uraian bentuk. Elemen 5–7 (nama, tahun, tema) tidak memiliki makna terpisah di dokumen desainer.</p></div>
  <div class="fgrid">
<?php $n = 0;
foreach (LogoContent::ELEMENTS as $k => $label) :
    $n++;
    $f = str_replace('.', '_', $k); ?>
    <div class="field full"><label for="<?= h($f) ?>"><?= $n ?>. <?= h($label) ?></label><textarea id="<?= h($f) ?>" name="<?= h($f) ?>" rows="2" maxlength="600"><?= h($values[$k] ?? '') ?></textarea></div>
<?php endforeach; ?>
  </div>
</section>
<section class="fsec">
  <div class="fsec__intro"><h2>Kredit pencipta</h2><p>Tampil hanya bila "Kredit pencipta logo" dinyalakan di Pengaturan (saat ini <strong><?= $winnerOn ? 'aktif' : 'mati' ?></strong>).</p></div>
  <div class="fgrid">
    <div class="field"><label for="logo_winner_name">Nama pencipta logo</label><input id="logo_winner_name" name="logo_winner_name" type="text" maxlength="120" value="<?= h($values['logo.winner_name']) ?>"></div>
    <div class="field"><label for="logo_winner_credit">Keterangan</label><input id="logo_winner_credit" name="logo_winner_credit" type="text" maxlength="300" value="<?= h($values['logo.winner_credit']) ?>"></div>
  </div>
</section>
<p class="muted">Aturan ruang bebas &amp; ukuran minimum: <strong><?= $rulesOn ? 'aktif' : 'mati (menunggu pedoman resmi)' ?></strong>. Ubah di <a href="/admin/pengaturan">Pengaturan</a>.</p>
<div class="savebar"><p>Perubahan tercatat di audit log.</p><div><button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan</button></div></div>
<?= $this->Form->end() ?>
</div>
