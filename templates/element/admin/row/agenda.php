<?php
/**
 * Aksi baris agenda.
 *
 * @var \App\View\AppView $this
 * @var \Agenda\Model\Entity\Agenda $a
 */
$id = (int)$a->id;
$items = [];
if ($a->published) {
    $items[] = ['label' => 'Lihat di situs', 'url' => '/agenda/' . $a->slug, 'icon' => 'external', 'external' => true];
}
$items[] = [
    'label' => 'Sembunyikan agenda', 'post' => '/admin/agenda/' . $id . '/hapus', 'icon' => 'eye', 'danger' => true,
    'hint' => 'Halaman agenda tidak lagi tampil di situs',
    'confirm' => 'Sembunyikan agenda "' . $a->title . '"? Halaman agenda tidak lagi tampil di situs.',
];
echo $this->element('admin/rowact', [
    'who' => $a->title, 'items' => $items,
    'primary' => ['label' => 'Ubah', 'url' => '/admin/agenda/' . $id . '/ubah', 'icon' => 'edit'],
]);
