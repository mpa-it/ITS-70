<?php
/**
 * @var \App\View\AppView $this
 * @var \Panitia\Model\Entity\CommitteeMember $member
 * @var array<int, \Panitia\Model\Entity\CommitteeRole> $roles
 */
$this->assign('title', 'Ubah anggota panitia');
?>
<header class="ph"><div><p class="ph__crumb"><a href="/admin/panitia">Susunan Panitia</a></p><h1>Ubah anggota panitia</h1></div></header>
<div class="card"><?= $this->Form->create($member, ['url' => '/admin/panitia/' . (int)$member->id . '/ubah']) ?><?= $this->element('Panitia.members_form', compact('member', 'roles')) ?><?= $this->Form->end() ?></div>
