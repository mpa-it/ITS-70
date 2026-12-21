<?php
/**
 * Aksi foto di editor album.
 *
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\EntityInterface $p
 * @var \Cake\Datasource\EntityInterface $a
 * @var int $coverId
 */
$url = '/admin/galeri/' . (int)$a->get('id') . '/foto/' . (int)$p->get('id');
$isCover = (int)$p->get('id') === $coverId;
$hide = [
    'label' => 'Sembunyikan foto', 'post' => $url, 'icon' => 'eye', 'danger' => true, 'fields' => ['aksi' => 'hapus'],
    'hint' => 'Tidak tampil di galeri; bisa dipulihkan admin', 'confirm' => 'Sembunyikan foto ini?',
];
echo $this->element('admin/rowact', [
    'who' => (string)($p->get('caption') ?? ''), 'items' => [$hide],
    'primary' => $isCover ? null : ['label' => 'Jadikan sampul', 'post' => $url, 'icon' => 'check', 'fields' => ['aksi' => 'sampul']],
]);
