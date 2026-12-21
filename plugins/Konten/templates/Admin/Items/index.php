<?php
/**
 * @var \App\View\AppView $this
 * @var array{tampil:string, bulan:string, q:string, pilar:int, status:string, kanal:string, pic:int, tanggal:string, hal:int, lewat:bool} $f
 * @var \Cake\I18n\Date $today
 * @var array{total:int, published:int, overdue:int, upcoming:int} $stats
 * @var array<string, list<\Konten\Model\Entity\ContentItem>> $days
 * @var list<\Konten\Model\Entity\ContentItem> $items
 * @var int $pages
 * @var int $page
 * @var int $count
 * @var array<int, string> $pillars
 * @var array<int, string> $pics
 * @var bool $canManage
 * @var bool $canImport
 * @var bool $isIts
 * @var list<string> $scopeNames
 */
use App\Service\IdDate;
use Cake\I18n\Date;
use Konten\Model\Entity\ContentItem;

$this->assign('title', 'Kalender Konten');
$months = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$url = static function (array $over) use ($f): string {
    $q = array_merge(['tampil' => $f['tampil'], 'bulan' => $f['bulan'], 'q' => $f['q'], 'pilar' => $f['pilar'], 'status' => $f['status'], 'kanal' => $f['kanal'], 'pic' => $f['pic'], 'tanggal' => $f['tanggal'], 'lewat' => $f['lewat'] ? 1 : null], $over);
    $q = array_filter($q, static fn($v): bool => $v !== '' && $v !== 0 && $v !== null);

    return '/admin/konten' . ($q ? '?' . http_build_query($q) : '');
};
$self = $url(['hal' => $page > 1 ? $page : null]);
$pct = $stats['total'] > 0 ? (int)round($stats['published'] * 100 / $stats['total']) : 0;
$monthStart = new Date($f['bulan'] . '-01');
$hasFilter = $f['lewat'] || $f['q'] !== '' || $f['pilar'] > 0 || $f['status'] !== '' || $f['kanal'] !== '' || $f['pic'] > 0;
$picNames = static fn(ContentItem $i): string => implode(', ', array_filter(array_map(static fn(int $id): string => $pics[$id] ?? '', $i->picIdList())));
?>
<header class="ph">
  <div>
    <p class="ph__crumb">Media &amp; Konten</p>
    <h1>Kalender Konten</h1>
    <p class="ph__sub">Rencana unggahan tim Media 70th: jadwal, pilar, kanal, PIC, dan status. Klik konten untuk mengubah<?= $canManage ? ', atau klik tanggal untuk menambah' : '' ?>.</p>
  </div>
  <div class="ph__actions">
<?php
$exUrl = static fn(string $fmt): string => str_replace('/admin/konten', '/admin/konten/ekspor', $url(['tampil' => null, 'bulan' => null, 'format' => $fmt]));
echo $this->element('admin/menu', ['label' => 'Ekspor', 'icon' => 'download', 'items' => [
    ['label' => 'Excel (.xlsx)', 'url' => $exUrl('xlsx'), 'icon' => 'file', 'hint' => 'Untuk diolah atau dibagikan ke tim'],
    ['label' => 'PDF', 'url' => $exUrl('pdf'), 'icon' => 'file', 'hint' => 'Siap cetak, rapi untuk rapat'],
    ['label' => 'CSV', 'url' => $exUrl('csv'), 'icon' => 'list', 'hint' => 'Data mentah untuk sistem lain'],
]]);
$dataItems = [];
if ($canImport) {
    $dataItems[] = ['label' => 'Impor kalender', 'url' => '/admin/konten/impor', 'icon' => 'upload', 'hint' => 'Unggah Excel/CSV; ada pratinjau sebelum disimpan'];
    $dataItems[] = ['label' => 'Sinkronkan dengan berkas', 'url' => '/admin/konten/sinkron', 'icon' => 'layers', 'hint' => 'Bandingkan dengan berkas terbaru, pilih yang diterapkan'];
}
if ($canManage) {
    $dataItems[] = ['label' => 'Unduh templat Excel', 'url' => '/admin/konten/templat', 'icon' => 'download', 'hint' => 'Berkas kosong siap diisi untuk kalender baru'];
}
if ($dataItems) {
    echo $this->element('admin/menu', ['label' => 'Impor & templat', 'icon' => 'upload', 'items' => $dataItems]);
}
if ($canManage) {
    echo $this->element('admin/menu', ['label' => 'Kelola', 'icon' => 'cog', 'items' => [
        ['label' => 'Arsip', 'url' => '/admin/konten/arsip', 'icon' => 'layers', 'hint' => 'Konten lama dan yang dihapus, bisa dikembalikan'],
        ['label' => 'Backup', 'url' => '/admin/konten/backup', 'icon' => 'shield', 'hint' => 'Salinan kalender dan arsip di server'],
        ['label' => 'Pilar & PIC', 'url' => '/admin/konten/master', 'icon' => 'cog', 'hint' => 'Daftar pilihan untuk formulir dan filter'],
    ]]);
}
?>
<?php if ($canManage) : ?>
    <a class="btn btn--gold" href="/admin/konten/baru?back=<?= rawurlencode($self) ?>" data-dialog-open="dlg-add"><?= $this->Icon->i('plus') ?>Tambah konten</a>
<?php endif; ?>
  </div>
</header>

<?php if ($isIts) : ?>
<div class="card"><p class="muted" style="margin:0"><?= $scopeNames ? 'Menampilkan hanya konten PIC: <strong>' . h(implode(', ', $scopeNames)) . '</strong>.' : '<strong>Akun Anda belum ditautkan ke PIC mana pun.</strong> Hubungi Admin untuk menautkan akun ini di Kalender Konten → Pilar &amp; PIC.' ?></p></div>
<?php endif; ?>
<div class="stats">
  <a class="stat" href="/admin/konten?tampil=daftar"><span class="stat__top">Total konten<span class="stat__ico"><?= $this->Icon->i('layers') ?></span></span><span class="stat__num"><?= (int)$stats['total'] ?></span><span class="stat__note">Seluruh jadwal</span></a>
  <a class="stat stat--ok" href="/admin/konten?tampil=daftar&amp;status=published"><span class="stat__top">Terbit<span class="stat__ico"><?= $this->Icon->i('check') ?></span></span><span class="stat__num"><?= (int)$stats['published'] ?></span><span class="stat__note"><?= $pct ?>% dari total</span></a>
  <div class="stat"><span class="stat__top">Akan datang<span class="stat__ico"><?= $this->Icon->i('calendar') ?></span></span><span class="stat__num"><?= (int)$stats['upcoming'] ?></span><span class="stat__note">Belum terbit, mulai hari ini</span></div>
  <a class="stat<?= $stats['overdue'] > 0 ? ' stat--warn' : '' ?>" href="/admin/konten?tampil=daftar&amp;lewat=1"><span class="stat__top">Lewat tanggal<span class="stat__ico"><?= $this->Icon->i('alert') ?></span></span><span class="stat__num"><?= (int)$stats['overdue'] ?></span><span class="stat__note">Lewat tanggal, belum terbit/ditunda</span></a>
</div>

<form class="toolbar" method="get" action="/admin/konten" role="search" aria-label="Saring konten">
  <input type="hidden" name="tampil" value="<?= h($f['tampil']) ?>"><input type="hidden" name="bulan" value="<?= h($f['bulan']) ?>">
  <label class="toolbar__search"><span class="visually-hidden">Cari</span><?= $this->Icon->i('search') ?><input type="search" name="q" value="<?= h($f['q']) ?>" placeholder="Cari judul, topik, catatan, CTA…" maxlength="80"></label>
  <label><span class="visually-hidden">Pilar</span><select name="pilar"><option value="">Semua pilar</option><?php foreach ($pillars as $id => $n) :
        ?><option value="<?= (int)$id ?>"<?= $f['pilar'] === $id ? ' selected' : '' ?>><?= h($n) ?></option><?php
                                                                                                             endforeach; ?></select></label>
  <label><span class="visually-hidden">Status</span><select name="status"><option value="">Semua status</option><?php foreach (ContentItem::STATUSES as $k => $n) :
        ?><option value="<?= h($k) ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php
                                                                                                                endforeach; ?></select></label>
  <label><span class="visually-hidden">Kanal</span><select name="kanal"><option value="">Semua kanal</option><?php foreach (ContentItem::CHANNELS as $k => $n) :
        ?><option value="<?= h($k) ?>"<?= $f['kanal'] === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php
                                                                                                             endforeach; ?></select></label>
<?php if (!$isIts) : ?>
  <label><span class="visually-hidden">PIC</span><select name="pic"><option value="">Semua PIC</option><?php foreach ($pics as $id => $n) :
        ?><option value="<?= (int)$id ?>"<?= $f['pic'] === $id ? ' selected' : '' ?>><?= h($n) ?></option><?php
                                                                                                       endforeach; ?></select></label>
<?php endif; ?>
  <button class="btn" type="submit"><?= $this->Icon->i('filter') ?>Terapkan</button>
<?php if ($hasFilter) : ?>
  <a class="toolbar__reset" href="<?= h($url(['q' => null, 'pilar' => null, 'status' => null, 'kanal' => null, 'pic' => null, 'lewat' => null])) ?>">Hapus filter</a>
<?php endif; ?>
</form>

<div class="viewbar">
<?php if ($f['tampil'] === 'kalender') :
    $prev = $monthStart->subMonths(1)->format('Y-m');
    $next = $monthStart->addMonths(1)->format('Y-m'); ?>
  <div class="monthnav">
    <a class="btn btn--ghost btn--sm" href="<?= h($url(['bulan' => $prev])) ?>" title="Bulan sebelumnya"><?= $this->Icon->i('chev-left') ?><span class="visually-hidden">Bulan sebelumnya</span></a>
    <h2><?= h($months[(int)$monthStart->format('n')]) ?> <?= h($monthStart->format('Y')) ?></h2>
    <a class="btn btn--ghost btn--sm" href="<?= h($url(['bulan' => $next])) ?>" title="Bulan berikutnya"><?= $this->Icon->i('chev-right') ?><span class="visually-hidden">Bulan berikutnya</span></a>
    <a class="btn btn--ghost btn--sm" href="<?= h($url(['bulan' => $today->format('Y-m')])) ?>">Bulan ini</a>
  </div>
<?php else : ?>
  <p class="muted"><?= (int)$count ?> konten<?= $f['tanggal'] !== '' ? ' pada ' . h(IdDate::long(new Date($f['tanggal']))) : '' ?><?= $f['lewat'] ? ' lewat tanggal' : '' ?><?= $hasFilter ? ' sesuai filter' : '' ?>.<?php if ($f['tanggal'] !== '') :
        ?> <a href="<?= h($url(['tanggal' => null])) ?>">Tampilkan semua tanggal</a><?php
                   endif; ?></p>
<?php endif; ?>
  <nav class="seg" aria-label="Tampilan">
    <a href="<?= h($url(['tampil' => 'kalender', 'tanggal' => null])) ?>"<?= $f['tampil'] === 'kalender' ? ' aria-current="page"' : '' ?>><?= $this->Icon->i('calendar') ?>Kalender</a>
    <a href="<?= h($url(['tampil' => 'daftar'])) ?>"<?= $f['tampil'] === 'daftar' ? ' aria-current="page"' : '' ?>><?= $this->Icon->i('list') ?>Daftar</a>
  </nav>
</div>

<?php if ($f['tampil'] === 'kalender') :
    $first = (int)$monthStart->format('w'); // 0 = Minggu
    $cursor = $monthStart->subDays($first);
    $lastDay = $monthStart->addMonths(1)->subDays(1);
    $cells = (int)(ceil(($first + (int)$lastDay->format('j')) / 7) * 7); ?>
<div class="cal">
  <div class="cal__head" aria-hidden="true"><span>MIN</span><span>SEN</span><span>SEL</span><span>RAB</span><span>KAM</span><span>JUM</span><span>SAB</span></div>
  <ol class="cal__grid" aria-label="Kalender <?= h($months[(int)$monthStart->format('n')]) ?> <?= h($monthStart->format('Y')) ?>">
    <?php for ($c = 0; $c < $cells; $c++) :
        $d = $cursor->addDays($c);
        $key = $d->format('Y-m-d');
        $inMonth = $d->format('Y-m') === $f['bulan'];
        $list = $inMonth ? ($days[$key] ?? []) : [];
        $cls = 'cal__day' . ($inMonth ? '' : ' cal__day--out') . ($key === $today->format('Y-m-d') ? ' cal__day--today' : '') . (in_array((int)$d->format('w'), [0, 6], true) ? ' cal__day--wk' : '') . ($inMonth && $list === [] ? ' cal__day--empty' : ''); ?>
    <li class="<?= $cls ?>">
      <div class="cal__top"><span class="cal__n"><span class="visually-hidden"><?= h(IdDate::weekday($d)) ?>, </span><?= h($d->format('j')) ?><span class="visually-hidden"> <?= h($months[(int)$d->format('n')]) ?></span></span>
        <?php if ($inMonth && $canManage) :
            ?><a class="cal__add" href="/admin/konten/baru?tanggal=<?= h($key) ?>&amp;back=<?= rawurlencode($self) ?>" data-dialog-open="dlg-add" data-date="<?= h($key) ?>" title="Tambah konten <?= h(IdDate::long($d)) ?>"><?= $this->Icon->i('plus') ?><span class="visually-hidden">Tambah konten <?= h(IdDate::long($d)) ?></span></a><?php
        endif; ?></div>
        <?php foreach (array_slice($list, 0, 3) as $i) :
            $ch = $i->channelList(); ?>
      <a class="chipc chipc--<?= h($i->status) ?><?= $i->isOverdue($today) ? ' chipc--overdue' : '' ?>" href="/admin/konten/<?= (int)$i->id ?>/ubah?back=<?= rawurlencode($self) ?>" title="<?= h($i->title) ?> · <?= h(ContentItem::STATUSES[$i->status] ?? $i->status) ?>"><span class="chipc__k"><i class="dot dot--<?= h($i->status) ?>" aria-hidden="true"></i><?= $ch ? '<span class="kn kn--' . h($ch[0]) . '">' . h($ch[0]) . '</span>' : '' ?><?= count($ch) > 1 ? '+' . (count($ch) - 1) . ' kanal' : '' ?></span><span class="chipc__t"><?= h($i->title) ?><span class="visually-hidden"> (<?= h(ContentItem::STATUSES[$i->status] ?? $i->status) ?>)</span></span></a>
        <?php endforeach; ?>
        <?php if (count($list) > 3) :
            ?><a class="cal__more" href="<?= h($url(['tampil' => 'daftar', 'tanggal' => $key])) ?>">+<?= count($list) - 3 ?> lainnya</a><?php
        endif; ?>
    </li>
    <?php endfor; ?>
  </ol>
</div>
<p class="legend" aria-label="Keterangan warna status"><?php foreach (ContentItem::STATUSES as $k => $n) :
    ?><span><i class="dot dot--<?= h($k) ?>" aria-hidden="true"></i><?= h($n) ?></span><?php
                                                       endforeach; ?><span>Bingkai oranye = lewat tanggal</span></p>
<?php else : ?>
<div class="card card--flush">
    <?php if ($items === []) : ?>
  <div class="empty"><?= $this->Icon->i('layers') ?><p><strong>Belum ada konten<?= $hasFilter ? ' yang cocok dengan filter' : '' ?>.</strong><br><?= $canManage ? 'Tambahkan konten atau impor dari berkas ekspor.' : 'Hubungi admin untuk menambahkan konten.' ?></p></div>
    <?php else : ?>
  <div class="tablewrap" tabindex="0" role="region" aria-label="Tabel data (geser ke samping bila perlu)"><table>
    <thead><tr><th>Tanggal</th><th>Judul &amp; topik</th><th>Pilar</th><th>Kanal</th><th>PIC</th><th>Status</th><th><span class="visually-hidden">Aksi</span></th></tr></thead>
    <tbody>
        <?php foreach ($items as $i) : ?>
      <tr>
        <td class="nowrap<?= $i->isOverdue($today) ? ' overdue' : '' ?>"><?= h(IdDate::short($i->scheduled_on)) ?><span class="cell-sub"><?= h(IdDate::weekday($i->scheduled_on)) ?><?= $i->isOverdue($today) ? ' · lewat' : '' ?></span></td>
        <td class="cell-title"><a href="/admin/konten/<?= (int)$i->id ?>/ubah?back=<?= rawurlencode($self) ?>"><?= h($i->title) ?></a><?php if ($i->topic) :
            ?><span class="cell-sub"><?= h($i->topic) ?></span><?php
                                                      endif; ?></td>
        <td><?= $i->pillar_id !== null ? h($pillars[$i->pillar_id] ?? '–') : '–' ?></td>
        <td><?php foreach ($i->channelList() as $c) :
            ?><span class="kn kn--<?= h($c) ?>"><?= h($c) ?></span> <?php
            endforeach; ?></td>
        <td><?= h($picNames($i) ?: '–') ?></td>
        <td>
            <?= $this->Form->create(null, ['url' => '/admin/konten/' . (int)$i->id . '/status', 'class' => 'stform']) ?>
            <input type="hidden" name="version" value="<?= (int)$i->version ?>"><input type="hidden" name="back" value="<?= h($self) ?>">
            <label class="visually-hidden" for="st-<?= (int)$i->id ?>">Status <?= h($i->title) ?></label>
            <select id="st-<?= (int)$i->id ?>" name="status" data-autosubmit><?php foreach (ContentItem::STATUSES as $k => $n) :
                ?><option value="<?= h($k) ?>"<?= $i->status === $k ? ' selected' : '' ?>><?= h($n) ?></option><?php
                           endforeach; ?></select>
            <button class="btn btn--sm" type="submit">Simpan</button>
            <?= $this->Form->end() ?>
        </td>
        <td class="rowact">
          <a href="/admin/konten/<?= (int)$i->id ?>/ubah?back=<?= rawurlencode($self) ?>">Ubah</a>
            <?php if ($canManage) : ?>
                <?= $this->Form->create(null, ['url' => '/admin/konten/' . (int)$i->id . '/arsip', 'data-confirm' => 'Arsipkan "' . $i->title . '"? Konten pindah ke Arsip dan bisa dikembalikan.']) ?><input type="hidden" name="back" value="<?= h($self) ?>"><button class="linkbtn" type="submit">Arsipkan</button><?= $this->Form->end() ?>
                <?= $this->Form->create(null, ['url' => '/admin/konten/' . (int)$i->id . '/hapus', 'data-confirm' => 'Hapus "' . $i->title . '" dari Kalender Konten? Konten disembunyikan (hapus-lunak) dan tercatat di audit log.']) ?><input type="hidden" name="back" value="<?= h($self) ?>"><button class="linkbtn linkbtn--danger" type="submit">Hapus</button><?= $this->Form->end() ?>
            <?php endif; ?>
        </td>
      </tr>
        <?php endforeach; ?>
    </tbody>
  </table></div>
        <?php if ($pages > 1) : ?>
  <div class="pager"><span>Halaman <?= (int)$page ?> dari <?= (int)$pages ?></span><nav aria-label="Halaman">
            <?php for ($p = 1; $p <= $pages; $p++) :
                ?><?= $p === $page ? '<span class="is-cur" aria-current="page">' . $p . '</span>' : '<a href="' . h($url(['hal' => $p])) . '">' . $p . '</a>' ?><?php
            endfor; ?></nav></div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($canManage) : ?>
<dialog class="dlg" id="dlg-add" aria-labelledby="dlg-add-t">
    <?= $this->Form->create(null, ['url' => '/admin/konten/baru']) ?>
    <div class="dlg__head"><h2 id="dlg-add-t">Tambah konten cepat</h2><button class="adm-iconbtn" type="button" data-dialog-close><?= $this->Icon->i('close') ?><span class="visually-hidden">Tutup</span></button></div>
    <input type="hidden" name="back" value="<?= h($self) ?>"><input type="hidden" name="status" value="todo"><input type="hidden" name="channels" value="">
    <div class="fgrid">
      <div class="field full"><label for="qa-title">Judul / brief <span class="req">*</span></label><input id="qa-title" name="title" type="text" maxlength="160" required></div>
      <div class="field"><label for="qa-date">Tanggal tayang <span class="req">*</span></label><input id="qa-date" name="scheduled_on" type="date" required value="<?= h($today->format('Y-m-d')) ?>"></div>
      <div class="field"><label for="qa-pilar">Pilar</label><select id="qa-pilar" name="pillar_id"><option value="">—</option><?php foreach ($pillars as $id => $n) :
            ?><option value="<?= (int)$id ?>"><?= h($n) ?></option><?php
                                                                                                                              endforeach; ?></select></div>
      <fieldset class="field full"><legend class="lbl-like">Kanal <span class="req">*</span></legend><div class="picks"><?php foreach (ContentItem::CHANNELS as $k => $n) :
            ?><label class="pick"><input type="checkbox" name="channels[]" value="<?= h($k) ?>"><span><?= h($n) ?></span></label><?php
                                                                                                                        endforeach; ?></div></fieldset>
    </div>
    <p class="muted">Rincian lain (PIC, CTA, catatan, tautan) dapat dilengkapi setelah disimpan.</p>
    <p class="dlg__actions"><button class="btn btn--ghost" type="button" data-dialog-close>Batal</button><button class="btn" type="submit"><?= $this->Icon->i('plus') ?>Simpan konten</button></p>
    <?= $this->Form->end() ?>
</dialog>
<?php endif; ?>
