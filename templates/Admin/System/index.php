<?php
/**
 * @var \App\View\AppView $this
 * @var array{version: string, sapi: string, status: string} $php
 * @var array<string, array{loaded: bool, purpose: string}> $extensions
 * @var array<string, string> $limits
 * @var array{framework: string, driver: string, server: string} $db
 * @var array{files: int, applied: int|null, pending: list<string>} $migrations
 * @var array<string, bool> $writable
 */
use App\Service\SystemInfo;

$this->assign('title', 'Info Sistem');
$chip = static fn(bool $ok, string $yes = 'Aktif', string $no = 'Tidak aktif'): string => $ok
    ? '<span class="chip chip--live">' . h($yes) . '</span>'
    : '<span class="chip chip--bad">' . h($no) . '</span>';
$missing = array_keys(array_filter($extensions, static fn(array $e): bool => !$e['loaded']));
$limitLabels = [
    'memory_limit' => 'Batas memori',
    'upload_max_filesize' => 'Ukuran unggah maksimum',
    'post_max_size' => 'Ukuran kiriman formulir maksimum',
    'max_execution_time' => 'Batas waktu proses (detik)',
];
?>
<header class="ph"><div><p class="ph__crumb">Sistem</p><h1>Info Sistem</h1>
<p class="ph__sub">Kondisi server yang benar-benar dipakai situs ini. Gunakan setelah mengubah versi PHP di hPanel. Halaman ini tidak menampilkan jalur folder, kata sandi, atau rahasia.</p></div></header>
<?php if ($php['status'] === 'ok' && $missing === []) : ?>
<div class="flash flash--success" role="status"><strong>Server siap.</strong> PHP <?= h($php['version']) ?> dan semua ekstensi wajib aktif.</div>
<?php elseif ($php['status'] === 'bad') : ?>
<div class="flash flash--error" role="alert"><strong>PHP <?= h($php['version']) ?> terlalu lama.</strong> Aplikasi butuh minimal PHP <?= h(SystemInfo::MIN_PHP) ?>.</div>
<?php else : ?>
<div class="flash flash--info" role="status"><?php
if ($php['status'] === 'warn') :
    ?><strong>PHP <?= h($php['version']) ?> berjalan normal,</strong> tetapi PHP <?= h(substr(SystemInfo::RECOMMENDED_PHP, 0, 3)) ?> disarankan (dukungan keamanan lebih panjang). <?php
endif;
if ($missing !== []) :
    ?><strong>Ekstensi belum aktif:</strong> <?= h(implode(', ', $missing)) ?>. Aktifkan di hPanel → Konfigurasi PHP → Ekstensi.<?php
endif; ?></div>
<?php endif; ?>
<div class="dgrid">
  <div class="card">
    <div class="card__head"><h2>PHP</h2><p>Versi yang dipakai web server (bisa berbeda dari PHP di SSH)</p></div>
    <dl class="kv">
      <div><dt>Versi PHP</dt><dd><strong><?= h($php['version']) ?></strong> <?= $php['status'] === 'ok' ? $chip(true, 'Disarankan') : ($php['status'] === 'warn' ? '<span class="chip">Minimal terpenuhi</span>' : $chip(false, '', 'Terlalu lama')) ?></dd></div>
      <div><dt>Mode server</dt><dd><?= h($php['sapi']) ?></dd></div>
<?php foreach ($limits as $k => $v) : ?>
      <div><dt><?= h($limitLabels[$k] ?? $k) ?></dt><dd><?= h(in_array($v, ['-1', '0'], true) ? 'Tidak dibatasi' : ($v !== '' ? $v : '-')) ?></dd></div>
<?php endforeach; ?>
    </dl>
  </div>
  <div class="card">
    <div class="card__head"><h2>Aplikasi &amp; basis data</h2></div>
    <dl class="kv">
      <div><dt>CakePHP</dt><dd><?= h($db['framework']) ?></dd></div>
      <div><dt>Basis data</dt><dd><?= h($db['driver']) ?> <?= h($db['server']) ?></dd></div>
      <div><dt>Migrasi</dt><dd><?php
        if ($migrations['applied'] === null) :
            ?><span class="chip chip--bad">Tabel migrasi tidak terbaca</span><?php
        elseif ($migrations['pending'] === []) :
            ?><?= $chip(true, 'Mutakhir') ?> <?= (int)$migrations['files'] ?> berkas migrasi sudah dijalankan<?php
        else :
            ?><span class="chip chip--bad"><?= count($migrations['pending']) ?> belum dijalankan</span> <?= h(implode(', ', $migrations['pending'])) ?>. Jalankan <code>bin/cake.php migrations migrate</code> lewat SSH.<?php
        endif; ?></dd></div>
<?php foreach ($writable as $name => $ok) : ?>
      <div><dt>Folder <?= h($name) ?></dt><dd><?= $chip($ok, 'Bisa ditulis', 'Tidak bisa ditulis') ?></dd></div>
<?php endforeach; ?>
    </dl>
  </div>
</div>
<div class="card">
  <div class="card__head"><h2>Ekstensi PHP wajib</h2></div>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel ekstensi (geser ke samping bila perlu)"><table class="sysext">
    <thead><tr><th scope="col">Ekstensi</th><th scope="col">Kegunaan</th><th scope="col">Status</th></tr></thead>
    <tbody>
<?php foreach ($extensions as $ext => $e) : ?>
      <tr><td><code><?= h($ext) ?></code></td><td><?= h($e['purpose']) ?></td><td><?= $chip($e['loaded']) ?></td></tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</div>
