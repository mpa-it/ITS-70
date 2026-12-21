<?php
/**
 * Aksi baris Kalender Konten.
 *
 * @var \App\View\AppView $this
 * @var \Konten\Model\Entity\ContentItem $i
 * @var bool $canManage
 * @var string $self alamat daftar saat ini (untuk kembali)
 */
$id = (int)$i->id;
$items = [];
if ($canManage) {
    $items[] = [
        'label' => 'Arsipkan', 'post' => '/admin/konten/' . $id . '/arsip', 'icon' => 'layers', 'fields' => ['back' => $self],
        'hint' => 'Pindah ke Arsip, bisa dikembalikan',
        'confirm' => 'Arsipkan "' . $i->title . '"? Konten pindah ke Arsip dan bisa dikembalikan.',
    ];
    $items[] = [
        'label' => 'Hapus', 'post' => '/admin/konten/' . $id . '/hapus', 'icon' => 'trash', 'danger' => true, 'fields' => ['back' => $self],
        'hint' => 'Disembunyikan (hapus-lunak) dan tercatat di audit log',
        'confirm' => 'Hapus "' . $i->title . '" dari Kalender Konten? Konten disembunyikan (hapus-lunak) dan tercatat di audit log.',
    ];
}
echo $this->element('admin/rowact', [
    'who' => $i->title, 'items' => $items,
    'primary' => ['label' => 'Ubah', 'url' => '/admin/konten/' . $id . '/ubah?back=' . rawurlencode($self), 'icon' => 'edit'],
]);
