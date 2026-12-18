<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, bool> $flags
 * @var array<string, string> $values
 * @var bool $isSa
 */
use App\Service\Settings;

$this->assign('title', 'Pengaturan');
?>
<header class="ph"><div><p class="ph__crumb">Sistem</p><h1>Pengaturan</h1><p class="ph__sub">Setiap perubahan langsung berlaku dan tercatat di audit log.</p></div></header>
<div class="dgrid">
  <div class="card">
    <div class="card__head"><h2>Fitur situs</h2></div>
    <ul class="switches">
<?php foreach ($flags as $name => $on) :
    [$label, $desc] = Settings::FLAG_INFO[$name] ?? [$name, '']; ?>
      <li>
        <span class="switches__txt"><strong><?= h($label) ?></strong><small><?= h($desc) ?></small></span>
<?php if (!$isSa && in_array($name, Settings::SUPER_ADMIN_FLAGS, true)) : ?>
        <span class="st <?= $on ? 'st--published' : 'st--todo' ?>"><?= $on ? 'Aktif' : 'Mati' ?></span>
<?php else : ?>
        <?= $this->Form->create(null, ['url' => '/admin/pengaturan/fitur']) ?>
          <input type="hidden" name="flag" value="<?= h($name) ?>"><input type="hidden" name="value" value="<?= $on ? '0' : '1' ?>">
          <button class="switch<?= $on ? ' is-on' : '' ?>" type="submit" role="switch" aria-checked="<?= $on ? 'true' : 'false' ?>"><span class="visually-hidden"><?= h($label) ?>: <?= $on ? 'aktif, klik untuk mematikan' : 'mati, klik untuk menyalakan' ?></span></button>
        <?= $this->Form->end() ?>
<?php endif; ?>
      </li>
<?php endforeach; ?>
    </ul>
  </div>
  <div class="card">
    <div class="card__head"><h2>Rekening penerimaan sponsorship</h2><p>Untuk tagihan kepada sponsor</p></div>
<?php if ($isSa) : ?>
    <?= $this->Form->create(null, ['url' => '/admin/pengaturan/nilai']) ?>
    <?php foreach (Settings::VALUES as $name => [$label, $hint]) :
        $id = 'v-' . str_replace('.', '-', $name); ?>
      <div class="field"><label for="<?= h($id) ?>"><?= h($label) ?></label><input id="<?= h($id) ?>" name="<?= h(str_replace('.', '_', $name)) ?>" type="text" maxlength="120" value="<?= h($values[$name]) ?>"><span class="hint"><?= h($hint) ?></span></div>
    <?php endforeach; ?>
      <button class="btn" type="submit"><?= $this->Icon->i('check') ?>Simpan</button>
    <?= $this->Form->end() ?>
<?php else : ?>
    <dl class="kv"><?php foreach (Settings::VALUES as $name => [$label]) :
        ?><dt><?= h($label) ?></dt><dd><?= $values[$name] !== '' ? h($values[$name]) : '<span class="muted">Belum diisi</span>' ?></dd><?php
                   endforeach; ?></dl>
    <p class="muted">Hanya Super Admin yang dapat mengubah data rekening.</p>
<?php endif; ?>
    <p class="muted">Data ini tidak tampil di situs publik. Isi hanya dengan rekening resmi panitia/departemen.</p>
  </div>
</div>
