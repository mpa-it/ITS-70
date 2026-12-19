<?php
/**
 * @var \App\View\AppView $this
 * @var array{records: list<array<string, mixed>>, invalid: list<array{0:int,1:string}>, warnings: list<array{0:int,1:string}>, existing: int, pillarsNew: list<string>, picsNew: list<string>, skippedHeaders: int}|null $preview
 * @var string $token
 * @var bool $canManage
 */
use Konten\Model\Entity\ContentItem;

$this->assign('title', 'Impor Kalender Konten');
?>
<header class="ph">
  <div><p class="ph__crumb"><a href="/admin/konten">Kalender Konten</a></p><h1>Impor konten</h1>
  <p class="ph__sub">Unggah berkas ekspor kalender lama (XLSX, lembar "Kalender Konten") atau CSV hasil "Ekspor CSV" panel ini. Sistem menampilkan pratinjau dulu; tidak ada yang tersimpan sebelum Anda menekan "Simpan impor".</p></div>
</header>

<?php if ($preview === null) : ?>
<div class="card">
    <?= $this->Form->create(null, ['url' => '/admin/konten/impor', 'type' => 'file']) ?>
    <div class="field"><label for="f-file">Berkas XLSX atau CSV <span class="req">*</span></label><input id="f-file" type="file" name="berkas" accept=".xlsx,.csv" required><span class="hint">Maksimal 2 MB. Kolom wajib: Tanggal dan Judul / brief.</span></div>
    <p class="muted">Ingin <strong>memperbarui</strong> konten yang sudah ada (status, PIC, tautan, judul) atau membuat kalender sama dengan berkas? Gunakan <a href="/admin/konten/sinkron">Sinkronkan dengan berkas</a>.</p>
    <?php if ($canManage) : ?>
    <p class="muted">Kalender konten baru? <a href="/admin/konten/templat">Unduh templat Excel</a> yang kolomnya sudah sesuai, isi, lalu unggah di sini. Kalender lama bisa diarsipkan dulu di <a href="/admin/konten/arsip">Arsip</a>.</p>
    <?php endif; ?>
    <ul class="muted">
      <li>Konten yang sudah ada (tanggal dan judul sama) <strong>dilewati</strong>, tidak ditimpa. Impor ulang aman.</li>
      <li>Pilar dan PIC yang belum ada dibuat otomatis sesuai teks di berkas.</li>
      <li>Baris judul bulan (mis. "Oktober 2026") diabaikan.</li>
    </ul>
    <button class="btn" type="submit"><?= $this->Icon->i('upload') ?>Unggah &amp; pratinjau</button>
    <?= $this->Form->end() ?>
</div>
<?php else :
    $n = count($preview['records']); ?>
<div class="stats">
  <div class="stat stat--ok"><span class="stat__top">Akan ditambahkan<span class="stat__ico"><?= $this->Icon->i('plus') ?></span></span><span class="stat__num"><?= $n ?></span><span class="stat__note">konten baru</span></div>
  <div class="stat"><span class="stat__top">Sudah ada<span class="stat__ico"><?= $this->Icon->i('check') ?></span></span><span class="stat__num"><?= (int)$preview['existing'] ?></span><span class="stat__note">dilewati, tidak ditimpa</span></div>
  <div class="stat<?= $preview['invalid'] ? ' stat--warn' : '' ?>"><span class="stat__top">Tidak valid<span class="stat__ico"><?= $this->Icon->i('alert') ?></span></span><span class="stat__num"><?= count($preview['invalid']) ?></span><span class="stat__note">baris tidak diimpor</span></div>
  <div class="stat stat--gold"><span class="stat__top">Master baru<span class="stat__ico"><?= $this->Icon->i('layers') ?></span></span><span class="stat__num"><?= count($preview['pillarsNew']) + count($preview['picsNew']) ?></span><span class="stat__note"><?= count($preview['pillarsNew']) ?> pilar · <?= count($preview['picsNew']) ?> PIC</span></div>
</div>
    <?php if ($preview['pillarsNew'] || $preview['picsNew']) : ?>
<div class="card"><h2>Master data baru</h2>
        <?php if ($preview['pillarsNew']) :
            ?><p><strong>Pilar:</strong> <?= h(implode(', ', $preview['pillarsNew'])) ?></p><?php
        endif; ?>
        <?php if ($preview['picsNew']) :
            ?><p><strong>PIC:</strong> <?= h(implode(', ', $preview['picsNew'])) ?></p><p class="muted">Nama yang mirip (mis. "Adhiguna" dan "Adhiguna (Lead)") dibuat terpisah sesuai berkas; gabungkan nanti bila perlu.</p><?php
        endif; ?>
</div>
    <?php endif; ?>
    <?php if ($preview['invalid'] || $preview['warnings']) : ?>
<div class="card"><h2>Catatan baris</h2><ul class="muted">
        <?php foreach ($preview['invalid'] as [$line, $why]) :
            ?><li><strong>Baris <?= (int)$line ?>:</strong> <?= h($why) ?> (tidak diimpor)</li><?php
        endforeach; ?>
        <?php foreach ($preview['warnings'] as [$line, $why]) :
            ?><li>Baris <?= (int)$line ?>: <?= h($why) ?></li><?php
        endforeach; ?>
</ul></div>
    <?php endif; ?>
    <?php if ($n > 0) : ?>
<div class="card card--flush">
  <div class="card__head"><h2>Pratinjau</h2><p><?= $n ?> konten baru<?= $n > 15 ? ', 15 pertama ditampilkan' : '' ?></p></div>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table><thead><tr><th>Tanggal</th><th>Judul</th><th>Pilar</th><th>Kanal</th><th>PIC</th><th>Status</th></tr></thead><tbody>
        <?php foreach (array_slice($preview['records'], 0, 15) as $r) : ?>
    <tr><td class="nowrap"><?= h((string)$r['scheduled_on']) ?></td><td class="cell-title"><?= h((string)$r['title']) ?></td><td><?= h((string)$r['pillar']) ?></td>
      <td><?php foreach ((array)$r['channels'] as $c) :
            ?><span class="kn kn--<?= h((string)$c) ?>"><?= h((string)$c) ?></span> <?php
          endforeach; ?></td>
      <td><?= h(implode(', ', (array)$r['pics'])) ?></td><td><span class="st st--<?= h((string)$r['status']) ?>"><?= h(ContentItem::STATUSES[(string)$r['status']] ?? '') ?></span></td></tr>
        <?php endforeach; ?>
  </tbody></table></div>
</div>
    <?php endif; ?>
<div class="card">
    <?php if ($n > 0) : ?>
        <?= $this->Form->create(null, ['url' => '/admin/konten/impor/simpan', 'data-confirm' => 'Simpan ' . $n . ' konten baru ke Kalender Konten?']) ?>
    <input type="hidden" name="token" value="<?= h($token) ?>">
    <p class="ph__actions"><a class="btn btn--ghost" href="/admin/konten/impor">Batal &amp; unggah ulang</a><button class="btn btn--gold" type="submit"><?= $this->Icon->i('check') ?>Simpan impor (<?= $n ?> konten)</button></p>
        <?= $this->Form->end() ?>
    <?php else : ?>
    <p>Tidak ada konten baru untuk diimpor.</p><p><a class="btn btn--ghost" href="/admin/konten">Kembali ke Kalender Konten</a></p>
    <?php endif; ?>
</div>
<?php endif; ?>
