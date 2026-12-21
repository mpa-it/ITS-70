<?php
/**
 * Aksi baris berita.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\NewsPost $p
 * @var bool $canPublish
 */
$id = (int)$p->id;
$items = [];
if ($p->status === 'published') {
    $items[] = ['label' => 'Lihat di situs', 'url' => '/berita/' . $p->slug, 'icon' => 'external', 'external' => true];
}
if ($canPublish) {
    $items[] = [
        'label' => 'Sembunyikan berita', 'post' => '/admin/berita/' . $id . '/hapus', 'icon' => 'eye', 'danger' => true,
        'hint' => 'Tidak tampil di situs dan panel', 'confirm' => 'Sembunyikan berita "' . $p->title . '"?',
    ];
}
echo $this->element('admin/rowact', [
    'who' => $p->title, 'items' => $items,
    'primary' => ['label' => 'Ubah', 'url' => '/admin/berita/' . $id . '/ubah', 'icon' => 'edit'],
]);
