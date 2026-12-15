<?php
/**
 * @var \Cake\View\View $this
 * @var \Panitia\Model\Entity\CommitteeMember $member
 * @var array<int, \Panitia\Model\Entity\CommitteeRole> $roles
 */
$this->assign('title', 'Tambah anggota panitia');
?>
<h1>Tambah anggota panitia</h1>
<div class="card"><?= $this->Form->create($member, ['url' => '/admin/panitia/baru']) ?><?= $this->element('Panitia.members_form', compact('member', 'roles')) ?><?= $this->Form->end() ?></div>
