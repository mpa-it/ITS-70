<?php
/**
 * @var \App\View\AppView $this
 * @var list<array{e:\Konten\Model\Entity\ContentPillar, n:int}> $pillars
 * @var list<array{e:\Konten\Model\Entity\ContentPic, n:int}> $pics
 * @var array<int, string> $its
 */
$this->assign('title', 'Pilar & PIC');
$block = function (string $kind, string $title, string $desc, array $rows) use ($its): void {
    ?>
<div class="card">
  <div class="card__head"><h2><?= h($title) ?></h2><p><?= h($desc) ?></p></div>
    <?= $this->Form->create(null, ['url' => '/admin/konten/master', 'class' => 'toolbar']) ?>
    <input type="hidden" name="jenis" value="<?= h($kind) ?>">
    <label class="toolbar__search"><span class="visually-hidden">Nama <?= h($title) ?> baru</span><?= $this->Icon->i('plus') ?><input type="search" name="name" maxlength="80" required placeholder="Tambah <?= h(mb_strtolower($title)) ?> baru…"></label>
    <button class="btn" type="submit">Tambah</button>
    <?= $this->Form->end() ?>
    <?php if ($rows === []) : ?>
  <p class="muted">Belum ada data.</p>
    <?php else : ?>
  <ul class="mlist">
        <?php foreach ($rows as $row) :
            $e = $row['e']; ?>
    <li<?= $e->active ? '' : ' class="mlist__off"' ?>>
            <?= $this->Form->create(null, ['url' => '/admin/konten/master']) ?>
        <input type="hidden" name="jenis" value="<?= h($kind) ?>"><input type="hidden" name="id" value="<?= (int)$e->id ?>">
        <label class="visually-hidden" for="m-<?= h($kind) ?>-<?= (int)$e->id ?>">Nama</label>
        <input id="m-<?= h($kind) ?>-<?= (int)$e->id ?>" type="text" name="name" value="<?= h($e->name) ?>" maxlength="80" required>
        <button class="btn btn--ghost btn--sm" type="submit">Simpan nama</button>
            <?= $this->Form->end() ?>
            <?= $this->Form->create(null, ['url' => '/admin/konten/master']) ?>
        <input type="hidden" name="jenis" value="<?= h($kind) ?>"><input type="hidden" name="id" value="<?= (int)$e->id ?>"><input type="hidden" name="active" value="<?= $e->active ? '0' : '1' ?>">
        <button class="linkbtn" type="submit"><?= $e->active ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            <?= $this->Form->end() ?>
            <?php if ($kind === 'pic') : ?>
                <?= $this->Form->create(null, ['url' => '/admin/konten/master']) ?>
        <input type="hidden" name="jenis" value="pic"><input type="hidden" name="id" value="<?= (int)$e->id ?>">
        <label class="visually-hidden" for="u-<?= (int)$e->id ?>">Akun Medkom ITS untuk <?= h($e->name) ?></label>
        <select id="u-<?= (int)$e->id ?>" name="user_id"><option value="0">Tanpa akun Medkom ITS</option><?php foreach ($its as $uid => $label) :
            ?><option value="<?= (int)$uid ?>"<?= (int)$e->user_id === $uid ? ' selected' : '' ?>><?= h($label) ?></option><?php
                      endforeach; ?></select>
        <button class="btn btn--ghost btn--sm" type="submit">Tautkan</button>
                <?= $this->Form->end() ?>
            <?php endif; ?>
      <span class="mlist__n"><?= (int)$row['n'] ?> konten<?= $e->active ? '' : ' · nonaktif' ?></span>
    </li>
        <?php endforeach; ?>
  </ul>
    <?php endif; ?>
</div>
    <?php
};
?>
<header class="ph">
  <div><p class="ph__crumb"><a href="/admin/konten">Kalender Konten</a></p><h1>Pilar &amp; PIC</h1>
  <p class="ph__sub">Daftar pilihan untuk formulir dan filter. Data tidak dihapus agar konten lama tetap bermakna; nonaktifkan bila tidak dipakai lagi.</p></div>
</header>
<div class="dgrid">
  <?php $block('pilar', 'Pilar', 'Kategori konten (mis. Event Hype, #SambungRasa).', $pillars); ?>
  <?php $block('pic', 'PIC', 'Penanggung jawab konten. Akun berperan Medkom ITS hanya melihat konten PIC yang ditautkan ke akunnya.', $pics); ?>
</div>
