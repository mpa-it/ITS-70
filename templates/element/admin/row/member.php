<?php
/**
 * Aksi baris anggota panitia.
 *
 * @var \App\View\AppView $this
 * @var \Panitia\Model\Entity\Member $m
 */
$id = (int)$m->id;
echo $this->element('admin/rowact', [
    'who' => $m->fullName(),
    'primary' => ['label' => 'Ubah', 'url' => '/admin/panitia/' . $id . '/ubah', 'icon' => 'edit'],
    'items' => [[
        'label' => 'Sembunyikan dari susunan', 'post' => '/admin/panitia/' . $id . '/hapus', 'icon' => 'eye', 'danger' => true,
        'hint' => 'Tidak tampil di halaman Panitia; data tetap tersimpan',
        'confirm' => 'Sembunyikan ' . $m->fullName() . ' dari susunan panitia?',
    ]],
]);
