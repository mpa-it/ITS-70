<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, mixed>|null $plan
 * @var string $token
 */
use Konten\Model\Entity\ContentItem;

$this->assign('title', 'Sinkronkan Kalender Konten');
$adds = $plan === null ? [] : (array)$plan['adds'];
$ups = $plan === null ? [] : (array)$plan['updates'];
$dels = $plan === null ? [] : (array)$plan['deletes'];
$total = count($adds) + count($ups) + count($dels);
?>
<header class="ph">
  <div><p class="ph__crumb"><a href="/admin/konten">Kalender Konten</a> / <a href="/admin/konten/impor">Impor</a></p><h1>Sinkronkan dengan berkas</h1>
  <p class="ph__sub">Bandingkan Kalender Konten dengan berkas XLSX/CSV terbaru. Anda melihat semua perbedaan dan memilih yang diterapkan; tidak ada yang tersimpan sebelum Anda menekan "Terapkan yang dipilih".</p></div>
</header>

<?php if ($plan === null) : ?>
<div class="card">
    <?= $this->Form->create(null, ['url' => '/admin/konten/sinkron', 'type' => 'file']) ?>
    <div class="field"><label for="f-file">Berkas XLSX atau CSV <span class="req">*</span></label><input id="f-file" type="file" name="berkas" accept=".xlsx,.csv" required><span class="hint">Maksimal 2 MB. Kolom wajib: Tanggal dan Judul / brief. Hanya kolom yang ada di berkas yang dibandingkan.</span></div>
    <ul class="muted">
      <li>Baris dicocokkan lewat <strong>tanggal + judul</strong>. Pada tanggal yang sama, satu baris berkas dan satu konten panel yang tak berpasangan dianggap konten yang sama dengan <strong>judul diubah</strong>.</li>
      <li>Konten di panel yang <strong>tidak ada di berkas</strong> hanya ditawarkan untuk disembunyikan (hapus-lunak, bisa dipulihkan lewat basis data); tidak pernah otomatis.</li>
      <li>Perubahan berisiko (mengosongkan isian, menurunkan status dari Terbit) <strong>tidak dicentang</strong> sejak awal.</li>
      <li>Bila konten diubah orang lain setelah pratinjau, barisnya dilewati dan dilaporkan.</li>
      <li>Sebelum menerapkan perubahan banyak baris, ekspor cadangan database lebih dulu.</li>
    </ul>
    <button class="btn" type="submit"><?= $this->Icon->i('upload') ?>Unggah &amp; bandingkan</button>
    <?= $this->Form->end() ?>
</div>
<?php else : ?>
<div class="stats">
  <div class="stat stat--ok"><span class="stat__top">Ditambahkan<span class="stat__ico"><?= $this->Icon->i('plus') ?></span></span><span class="stat__num"><?= count($adds) ?></span><span class="stat__note">konten baru</span></div>
  <div class="stat stat--gold"><span class="stat__top">Diperbarui<span class="stat__ico"><?= $this->Icon->i('edit') ?></span></span><span class="stat__num"><?= count($ups) ?></span><span class="stat__note">isi berbeda dari berkas</span></div>
  <div class="stat<?= $dels ? ' stat--warn' : '' ?>"><span class="stat__top">Tidak ada di berkas<span class="stat__ico"><?= $this->Icon->i('eye') ?></span></span><span class="stat__num"><?= count($dels) ?></span><span class="stat__note">kandidat disembunyikan</span></div>
  <div class="stat"><span class="stat__top">Sudah sama<span class="stat__ico"><?= $this->Icon->i('check') ?></span></span><span class="stat__num"><?= (int)$plan['same'] ?></span><span class="stat__note">tidak diubah</span></div>
</div>
    <?php if ($plan['pillarsNew'] || $plan['picsNew']) : ?>
<div class="card"><h2>Master data baru</h2>
        <?php if ($plan['pillarsNew']) :
            ?><p><strong>Pilar:</strong> <?= h(implode(', ', (array)$plan['pillarsNew'])) ?></p><?php
        endif; ?>
        <?php if ($plan['picsNew']) :
            ?><p><strong>PIC:</strong> <?= h(implode(', ', (array)$plan['picsNew'])) ?></p><p class="muted">Dibuat otomatis hanya bila ada baris terpilih yang memakainya. Nama dengan peran di kurung (mis. "Krajan.bisri (Desain)") menjadi PIC tersendiri.</p><?php
        endif; ?>
</div>
    <?php endif; ?>
    <?php if ($plan['invalid'] || $plan['warnings'] || $plan['blocked']) : ?>
<div class="card"><h2>Catatan</h2><ul class="muted">
        <?php foreach ((array)$plan['invalid'] as [$line, $why]) :
            ?><li><strong>Baris <?= (int)$line ?>:</strong> <?= h((string)$why) ?> (tidak diproses)</li><?php
        endforeach; ?>
        <?php foreach ((array)$plan['warnings'] as [$line, $why]) :
            ?><li>Baris <?= (int)$line ?>: <?= h((string)$why) ?></li><?php
        endforeach; ?>
        <?php foreach ((array)$plan['blocked'] as $b) :
            ?><li><strong><?= h((string)$b) ?>:</strong> tidak ditambahkan karena kunci impornya sudah dipakai konten lain atau konten yang pernah disembunyikan.</li><?php
        endforeach; ?>
</ul></div>
    <?php endif; ?>

    <?php if ($total === 0) : ?>
<div class="card"><p><strong>Kalender sudah sama dengan berkas.</strong> Tidak ada yang perlu diubah.</p><p><a class="btn btn--ghost" href="/admin/konten">Kembali ke Kalender Konten</a></p></div>
    <?php else : ?>
        <?= $this->Form->create(null, ['url' => '/admin/konten/sinkron/simpan', 'data-confirm' => 'Terapkan perubahan terpilih ke Kalender Konten? Pastikan cadangan database sudah ada.']) ?>
<input type="hidden" name="token" value="<?= h($token) ?>">

        <?php if ($ups) : ?>
<div class="card card--flush">
  <div class="card__head"><h2>Perbarui konten yang sudah ada</h2><p>Nilai lama → nilai baru. Baris berisiko tidak dicentang.</p></div>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel pembaruan (geser ke samping bila perlu)"><table><thead><tr><th scope="col">Terapkan</th><th scope="col">Tanggal</th><th scope="col">Konten</th><th scope="col">Perubahan</th></tr></thead><tbody>
            <?php foreach ($ups as $u) : ?>
    <tr>
      <td><input type="checkbox" name="pilih[]" value="<?= h((string)$u['id']) ?>" id="c-<?= h((string)$u['id']) ?>" aria-label="Terapkan perubahan: <?= h((string)$u['title']) ?>"<?= $u['risky'] ? '' : ' checked' ?>></td>
      <td class="nowrap"><?= h((string)$u['date']) ?></td>
      <td class="cell-title"><label for="c-<?= h((string)$u['id']) ?>"><?= h((string)$u['title']) ?></label>
                <?php if ($u['rename']) :
                    ?><br><span class="sync-tag sync-tag--info">Ubah judul</span><?php
                endif; ?>
                <?php if ($u['risky']) :
                    ?><br><span class="sync-tag sync-tag--risk">Berisiko: mengosongkan isian / menurunkan status</span><?php
                endif; ?></td>
      <td><ul class="sync-diff">
                <?php foreach ((array)$u['changes'] as $c) : ?>
        <li><strong><?= h((string)$c['label']) ?>:</strong> <del><?= $c['old'] === '' ? '(kosong)' : h(mb_substr((string)$c['old'], 0, 90)) ?></del> → <ins><?= $c['new'] === '' ? '(kosong)' : h(mb_substr((string)$c['new'], 0, 90)) ?></ins></li>
                <?php endforeach; ?>
      </ul></td>
    </tr>
            <?php endforeach; ?>
  </tbody></table></div>
</div>
        <?php endif; ?>

        <?php if ($adds) : ?>
<div class="card card--flush">
  <div class="card__head"><h2>Tambahkan konten baru</h2><p><?= count($adds) ?> baris ada di berkas tetapi belum ada di panel.</p></div>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel konten baru (geser ke samping bila perlu)"><table><thead><tr><th scope="col">Terapkan</th><th scope="col">Tanggal</th><th scope="col">Judul</th><th scope="col">Pilar</th><th scope="col">Kanal</th><th scope="col">PIC</th><th scope="col">Status</th></tr></thead><tbody>
            <?php foreach ($adds as $a) :
                $r = (array)$a['record']; ?>
    <tr>
      <td><input type="checkbox" name="pilih[]" value="<?= h((string)$a['id']) ?>" aria-label="Tambahkan: <?= h((string)$r['title']) ?>" checked></td>
      <td class="nowrap"><?= h((string)$r['scheduled_on']) ?></td><td class="cell-title"><?= h((string)$r['title']) ?></td><td><?= h((string)$r['pillar']) ?></td>
      <td><?= h(implode(', ', array_map('strval', (array)$r['channels']))) ?></td><td><?= h(implode(', ', array_map('strval', (array)$r['pics']))) ?></td>
      <td><span class="st st--<?= h((string)$r['status']) ?>"><?= h(ContentItem::STATUSES[(string)$r['status']] ?? '') ?></span></td>
    </tr>
            <?php endforeach; ?>
  </tbody></table></div>
</div>
        <?php endif; ?>

        <?php if ($dels) : ?>
<div class="card card--flush">
  <div class="card__head"><h2>Ada di panel, tidak ada di berkas</h2><p>Tidak dicentang. Centang hanya yang memang dibatalkan; konten disembunyikan (hapus-lunak), bukan dihapus permanen.</p></div>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel konten yang tidak ada di berkas (geser ke samping bila perlu)"><table><thead><tr><th scope="col">Sembunyikan</th><th scope="col">Tanggal</th><th scope="col">Judul</th><th scope="col">Status</th></tr></thead><tbody>
            <?php foreach ($dels as $d) : ?>
    <tr>
      <td><input type="checkbox" name="pilih[]" value="<?= h((string)$d['id']) ?>" aria-label="Sembunyikan: <?= h((string)$d['title']) ?>"></td>
      <td class="nowrap"><?= h((string)$d['date']) ?></td><td class="cell-title"><?= h((string)$d['title']) ?></td>
      <td><span class="st st--<?= h((string)$d['status']) ?>"><?= h(ContentItem::STATUSES[(string)$d['status']] ?? '') ?></span></td>
    </tr>
            <?php endforeach; ?>
  </tbody></table></div>
</div>
        <?php endif; ?>

<div class="card">
  <p class="ph__actions"><a class="btn btn--ghost" href="/admin/konten/sinkron">Batal &amp; unggah ulang</a><button class="btn btn--gold" type="submit"><?= $this->Icon->i('check') ?>Terapkan yang dipilih</button></p>
</div>
        <?= $this->Form->end() ?>
    <?php endif; ?>
<?php endif; ?>
