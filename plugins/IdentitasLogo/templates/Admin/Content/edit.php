<?php
/**
 * @var \Cake\View\View $this
 * @var array<string,string> $values
 * @var list<string> $errors
 * @var bool $winnerOn
 * @var bool $rulesOn
 */
$this->assign('title', 'Identitas Logo');
?>
<h1>Identitas Logo</h1>
<p class="muted">Teks di bawah tampil di halaman publik /identitas-logo hanya bila diisi. Isi setelah disetujui panitia; sistem tidak membuat tafsir sendiri.</p>
<?php if ($errors !== []) : ?>
<div class="flash flash--error" role="alert"><?php foreach ($errors as $e) :
    ?><p><?= h($e) ?></p><?php
                                             endforeach; ?></div>
<?php endif; ?>
<div class="card">
<?= $this->Form->create(null, ['url' => '/admin/identitas-logo']) ?>
<label for="logo_meaning">Makna logo (maks. 4000 karakter)</label>
<textarea id="logo_meaning" name="logo_meaning" rows="8" maxlength="4000"><?= h($values['logo.meaning']) ?></textarea>
<label for="logo_winner_name">Nama pembuat logo</label>
<input id="logo_winner_name" name="logo_winner_name" type="text" maxlength="120" value="<?= h($values['logo.winner_name']) ?>">
<label for="logo_winner_credit">Kredit / keterangan</label>
<input id="logo_winner_credit" name="logo_winner_credit" type="text" maxlength="300" value="<?= h($values['logo.winner_credit']) ?>">
<p class="muted">Blok pemenang: <strong><?= $winnerOn ? 'AKTIF' : 'MATI' ?></strong> · Aturan ruang bebas &amp; ukuran minimum: <strong><?= $rulesOn ? 'AKTIF' : 'MATI (menunggu pedoman resmi)' ?></strong>. Ubah di <a href="/admin/pengaturan">Pengaturan</a>.</p>
<button class="btn btn--primary" type="submit">Simpan</button>
<?= $this->Form->end() ?>
</div>
