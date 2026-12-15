<?php
/**
 * @var \Cake\View\View $this
 * @var \App\Model\Entity\User $user
 */
$mgr = in_array($user->role, ['super_admin', 'admin'], true);
$quick = [['/admin/konten', 'Kalender Konten', 'Rencana & status konten Medkom']];
if ($mgr) {
    array_unshift($quick, ['/admin/agenda', 'Agenda', 'Tanggal, lokasi, waktu, deskripsi']);
    $quick[] = ['/admin/panitia', 'Panitia', 'Susunan & nama panitia'];
    $quick[] = ['/admin/sponsor', 'Data Sponsor', 'Calon sponsor dari formulir'];
    $quick[] = ['/admin/outbox', 'Outbox Email', 'Antrean & status email'];
    $quick[] = ['/admin/pengaturan', 'Pengaturan', 'Fitur & konfigurasi situs'];
}
if ($user->role === 'super_admin') {
    $quick[] = ['/admin/proposal', 'Proposal', 'Berkas proposal sponsorship'];
    $quick[] = ['/admin/pengguna', 'Pengguna', 'Akun & peran staf'];
    $quick[] = ['/admin/audit', 'Audit Log', 'Jejak aktivitas tak dapat diubah'];
}
?>
<section class="hello"><p class="tag">Ringkasan</p><h1>Halo, <?= h($user->name) ?></h1><p>Peran: <code><?= h($user->role) ?></code> · Goes to 70th Teknik Sipil ITS · Sambung Rasa, Sambang Kampus</p></section>
<h2>Pintasan</h2>
<ul class="quick">
<?php foreach ($quick as [$href, $label, $desc]) : ?><li><a href="<?= h($href) ?>"><b><?= h($label) ?></b><small><?= h($desc) ?></small></a></li>
<?php endforeach; ?>
</ul>
