<?php
/**
 * @var \App\View\AppView $this
 * @var \Panitia\Model\Entity\CommitteeMember $member
 * @var array<int, \Panitia\Model\Entity\CommitteeRole> $roles
 */
$this->assign('title', 'Tambah anggota panitia');
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/panitia">Susunan Panitia</a></p><h1>Tambah anggota panitia</h1></div></header>
<div class="card"><?= $this->Form->create($member, ['url' => '/admin/panitia/baru']) ?><?= $this->element('Panitia.members_form', compact('member', 'roles')) ?><?= $this->Form->end() ?></div>
