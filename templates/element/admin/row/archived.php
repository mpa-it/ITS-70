<?php
/**
 * Aksi baris arsip/terhapus Kalender Konten.
 *
 * @var \App\View\AppView $this
 * @var \Konten\Model\Entity\ContentItem $i
 * @var string $jenis 'arsip' atau 'terhapus'
 */
echo $this->element('admin/rowact', [
    'who' => $i->title,
    'items' => [],
    'primary' => [
        'label' => $jenis === 'arsip' ? 'Kembalikan' : 'Pulihkan', 'post' => '/admin/konten/' . (int)$i->id . '/pulihkan', 'icon' => 'check',
        'fields' => ['jenis' => $jenis],
        'confirm' => ($jenis === 'arsip' ? 'Kembalikan "' : 'Pulihkan "') . $i->title . '" ke kalender aktif?',
    ],
]);
