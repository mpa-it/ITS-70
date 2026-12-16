<?php
/**
 * @var \App\View\AppView $this
 * @var array{invitations:int, pending:int, approved:int, people:int, arrived:int, remaining:int, groupsFull:int, groupsPartial:int} $stats
 * @var \App\Model\Entity\User $user
 */
$this->assign('title', 'Pindai QR Civil Bukber');
$scannerOnly = $user->role === \App\Model\Entity\User::ROLE_SCANNER;
?>
<div class="scan" data-scan>
  <header class="scan__top">
    <?php if (!$scannerOnly) :
        ?><a class="scan__back" href="/admin/bukber"><?= $this->Icon->i('arrow-left') ?><span class="visually-hidden">Kembali ke daftar undangan</span></a><?php
    endif; ?>
    <div class="scan__title"><h1>Check-in Civil Bukber</h1><small><?= h($user->name) ?> · <button class="scan__dev" type="button" data-device-edit>Perangkat: <span data-device>–</span></button></small></div>
    <p class="scan__count" aria-live="polite"><b data-arrived><?= (int)$stats['arrived'] ?></b><span>/ <span data-people><?= (int)$stats['people'] ?></span> hadir</span></p>
    <?= $this->Form->create(null, ['url' => '/admin/keluar', 'class' => 'scan__out']) ?><button type="submit" title="Keluar"><?= $this->Icon->i('logout') ?><span class="visually-hidden">Keluar</span></button><?= $this->Form->end() ?>
  </header>

  <section class="scan__cam" aria-label="Kamera pemindai">
    <video data-video playsinline muted aria-hidden="true"></video>
    <canvas data-canvas hidden></canvas>
    <div class="scan__frame" aria-hidden="true"><i></i><i></i><i></i><i></i><span class="scan__laser"></span></div>
    <div class="scan__start" data-start-panel>
      <p>Arahkan kamera ke kode QR undangan. Pindaian diproses langsung ke server; beberapa petugas dapat memindai bersamaan.</p>
      <button class="btn btn--gold" type="button" data-start><?= $this->Icon->i('eye') ?>Mulai kamera</button>
      <p class="scan__hint" data-cam-error hidden></p>
    </div>
    <button class="scan__switch" type="button" data-switch hidden><?= $this->Icon->i('layers') ?><span>Ganti kamera</span></button>
  </section>

  <section class="scan__result" data-result data-state="idle" aria-live="assertive" aria-atomic="true">
    <p class="scan__status" data-status>Siap memindai.</p>
    <div class="scan__guest" data-guest hidden>
      <p class="scan__name" data-name></p>
      <p class="scan__meta" data-meta></p>
      <div class="scan__bar" aria-hidden="true"><span data-bar></span></div>
      <p class="scan__quota" data-quota></p>
    </div>
    <div class="scan__group" data-group hidden>
      <p class="scan__ask">Berapa orang masuk sekarang?</p>
      <div class="scan__stepper">
        <button type="button" class="scan__step" data-minus aria-label="Kurangi">−</button>
        <output data-n>1</output>
        <button type="button" class="scan__step" data-plus aria-label="Tambah">+</button>
      </div>
      <div class="scan__actions"><button class="btn btn--ghost" type="button" data-cancel>Batal</button><button class="btn btn--gold btn--lg" type="button" data-confirm-in>Masukkan <span data-n2>1</span> orang</button></div>
    </div>
    <div class="scan__actions" data-retry-row hidden><button class="btn btn--gold" type="button" data-retry>Coba lagi</button><button class="btn btn--ghost" type="button" data-cancel>Batal</button></div>
  </section>

  <section class="scan__tools">
    <label class="scan__auto"><input type="checkbox" data-auto-group><span>Kelompok: langsung masukkan semua sisa kuota</span></label>
    <details class="scan__manual">
      <summary><?= $this->Icon->i('search') ?>Cari tanpa QR (nama / kode / angkatan)</summary>
      <div class="field"><label for="scan-q" class="visually-hidden">Cari tamu</label><input id="scan-q" type="search" autocomplete="off" placeholder="mis. Budi, BK-7F3K9, 2005" data-search></div>
      <ul class="scan__found" data-found></ul>
    </details>
    <h2 class="scan__h">Pindaian terakhir <small>(semua petugas)</small></h2>
    <ol class="scan__recent" data-recent><li class="muted">Memuat…</li></ol>
  </section>
</div>
