<?php
/**
 * Aksi baris sponsor etalase.
 *
 * @var \App\View\AppView $this
 * @var \Cake\Datasource\EntityInterface $s
 */
$id = (int)$s->get('id');
$pub = (bool)$s->get('published');
echo $this->element('admin/rowact', [
    'who' => (string)$s->get('name'),
    'primary' => ['label' => 'Ubah', 'url' => '/admin/etalase/' . $id . '/ubah', 'icon' => 'edit'],
    'items' => [
        [
            'label' => $pub ? 'Sembunyikan dari situs' : 'Tayangkan di situs', 'post' => '/admin/etalase/' . $id . '/tayang',
            'icon' => 'eye', 'fields' => ['version' => (int)$s->get('version')],
            'hint' => $pub ? 'Logo tidak lagi tampil di halaman Sponsorship' : 'Logo tampil di halaman Sponsorship',
        ],
        [
            'label' => 'Hapus permanen', 'url' => '/admin/etalase/' . $id . '/hapus', 'icon' => 'trash', 'danger' => true,
            'hint' => 'Ada halaman konfirmasi sebelum dihapus',
        ],
    ],
]);
