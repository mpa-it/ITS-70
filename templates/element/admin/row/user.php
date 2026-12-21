<?php
/**
 * Aksi baris akun staf.
 *
 * @var \App\View\AppView $this
 * @var \App\Model\Entity\User $u
 * @var int $me
 * @var bool $on
 */
$id = (int)$u->id;
if (!$on) {
    echo $this->element('admin/rowact', ['who' => $u->name, 'primary' => ['label' => 'Aktifkan', 'post' => '/admin/pengguna/' . $id . '/aktifkan', 'icon' => 'check']]);

    return;
}
$items = [];
if ($u->id !== $me) {
    if ($u->hasTwoFactor()) {
        $items[] = [
            'label' => 'Reset 2FA', 'post' => '/admin/pengguna/' . $id . '/reset-2fa', 'icon' => 'key',
            'hint' => 'Wajib mendaftarkan autentikator lagi saat masuk',
            'confirm' => 'Reset 2FA ' . $u->email . '? Ia harus mendaftarkan autentikator lagi saat masuk.',
        ];
    }
    $items[] = [
        'label' => 'Nonaktifkan akun', 'post' => '/admin/pengguna/' . $id . '/nonaktifkan', 'icon' => 'close', 'danger' => true,
        'hint' => 'Tidak bisa masuk sampai diaktifkan lagi',
        'confirm' => 'Nonaktifkan akun ' . $u->email . '? Ia tidak dapat masuk sampai diaktifkan kembali.',
    ];
}
echo $this->element('admin/rowact', [
    'who' => $u->name, 'items' => $items,
    'primary' => ['label' => 'Ubah', 'url' => '/admin/pengguna/' . $id . '/ubah', 'icon' => 'edit'],
]);
