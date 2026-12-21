<?php
/**
 * @var \App\View\AppView $this
 * @var string $jenis
 * @var string $q
 * @var list<\Konten\Model\Entity\ContentItem> $items
 * @var int $count
 * @var int $pages
 * @var int $page
 * @var int $arsipN
 * @var int $hapusN
 * @var int $liveN
 * @var \Cake\I18n\Date $today
 * @var array<int, string> $pillars
 * @var array<int, string> $pics
 */
use App\Service\IdDate;
use Konten\Model\Entity\ContentItem;

$this->assign('title', 'Arsip Kalender Konten');
$u = static fn(array $o): string => '/admin/konten/arsip?' . http_build_query(array_filter(['jenis' => $jenis, 'q' => $q] + $o, static fn($v): bool => $v !== '' && $v !== null));
$picNames = static fn(ContentItem $i): string => implode(', ', array_filter(array_map(static fn(int $id): string => $pics[$id] ?? '', $i->picIdList())));
?>
<header class="ph">
  <div>
    <p class="ph__crumb"><a href="/admin/konten">Kalender Konten</a></p>
    <h1>Arsip</h1>
    <p class="ph__sub">Database konten sebelumnya. Konten arsip tidak muncul di kalender aktif, tetapi tetap tersimpan dan bisa dikembalikan. Tab "Terhapus" menampung konten yang pernah dihapus.</p>
  </div>
  <div class="ph__actions">
    <a class="btn btn--ghost" href="/admin/konten/backup"><?= $this->Icon->i('shield') ?>Backup arsip</a>
<?= $this->element('admin/menu', ['label' => 'Templat', 'icon' => 'download', 'items' => [
    ['label' => 'Unduh templat Excel', 'url' => '/admin/konten/templat', 'icon' => 'download', 'hint' => 'Berkas kosong siap diisi untuk kalender baru'],
]]) ?>
    <a class="btn btn--gold" href="/admin/konten/impor"><?= $this->Icon->i('upload') ?>Impor kalender baru</a>
  </div>
</header>

<div class="card">
  <div class="card__head"><h2>Arsipkan kalender sebelumnya</h2><p>Untuk memulai kalender baru: arsipkan semua konten aktif sampai tanggal tertentu, lalu impor templat yang sudah diisi. Saat ini ada <?= (int)$liveN ?> konten aktif.</p></div>
    <?= $this->Form->create(null, ['url' => '/admin/konten/arsip/massal', 'class' => 'toolbar', 'data-confirm' => 'Arsipkan semua konten aktif sampai tanggal yang dipilih? Konten bisa dikembalikan satu per satu dari halaman ini.']) ?>
    <label>Sampai tanggal (termasuk)<br><input type="date" name="sampai" required value="<?= h($today->format('Y-m-d')) ?>"></label>
    <button class="btn btn--gold" type="submit"><?= $this->Icon->i('layers') ?>Arsipkan</button>
    <?= $this->Form->end() ?>
</div>

<div class="viewbar">
  <p class="muted"><?= (int)$count ?> konten<?= $q !== '' ? ' sesuai pencarian' : '' ?>.</p>
  <nav class="seg" aria-label="Jenis">
    <a href="<?= h($u(['jenis' => 'arsip', 'hal' => null])) ?>"<?= $jenis === 'arsip' ? ' aria-current="page"' : '' ?>>Arsip (<?= (int)$arsipN ?>)</a>
    <a href="<?= h($u(['jenis' => 'terhapus', 'hal' => null])) ?>"<?= $jenis === 'terhapus' ? ' aria-current="page"' : '' ?>>Terhapus (<?= (int)$hapusN ?>)</a>
  </nav>
</div>
<form class="toolbar" method="get" action="/admin/konten/arsip" role="search" aria-label="Cari di arsip">
  <input type="hidden" name="jenis" value="<?= h($jenis) ?>">
  <label class="toolbar__search"><span class="visually-hidden">Cari</span><?= $this->Icon->i('search') ?><input type="search" name="q" value="<?= h($q) ?>" placeholder="Cari judul, topik, catatan…" maxlength="80"></label>
  <button class="btn" type="submit"><?= $this->Icon->i('filter') ?>Cari</button>
</form>

<div class="card card--flush">
<?php if ($items === []) : ?>
  <div class="empty"><?= $this->Icon->i('layers') ?><p><strong><?= $jenis === 'arsip' ? 'Belum ada konten di arsip.' : 'Tidak ada konten yang dihapus.' ?></strong></p></div>
<?php else : ?>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
    <thead><tr><th>Tanggal</th><th>Judul &amp; topik</th><th>Pilar</th><th>PIC</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
    <tbody>
    <?php foreach ($items as $i) : ?>
      <tr>
        <td class="nowrap"><?= h(IdDate::short($i->scheduled_on)) ?><span class="cell-sub"><?= h(IdDate::weekday($i->scheduled_on)) ?></span></td>
        <td class="cell-title"><?= h($i->title) ?><?php if ($i->topic) :
            ?><span class="cell-sub"><?= h($i->topic) ?></span><?php
                               endif; ?></td>
        <td><?= $i->pillar_id !== null ? h($pillars[$i->pillar_id] ?? '–') : '–' ?></td>
        <td><?= h($picNames($i) ?: '–') ?></td>
        <td><span class="st st--<?= h($i->status) ?>"><?= h(ContentItem::STATUSES[$i->status] ?? $i->status) ?></span></td>
        <td class="rowact">
            <?= $this->Form->create(null, ['url' => '/admin/konten/' . (int)$i->id . '/pulihkan', 'data-confirm' => ($jenis === 'arsip' ? 'Kembalikan "' : 'Pulihkan "') . $i->title . '" ke kalender aktif?']) ?>
          <input type="hidden" name="jenis" value="<?= h($jenis) ?>">
          <button class="linkbtn" type="submit"><?= $jenis === 'arsip' ? 'Kembalikan' : 'Pulihkan' ?></button>
            <?= $this->Form->end() ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
    <?php if ($pages > 1) : ?>
  <div class="pager"><span>Halaman <?= (int)$page ?> dari <?= (int)$pages ?></span><nav aria-label="Halaman">
        <?php for ($p = 1; $p <= $pages; $p++) :
            ?><?= $p === $page ? '<span class="is-cur" aria-current="page">' . $p . '</span>' : '<a href="' . h($u(['hal' => $p])) . '">' . $p . '</a>' ?><?php
        endfor; ?></nav></div>
    <?php endif; ?>
<?php endif; ?>
</div>
