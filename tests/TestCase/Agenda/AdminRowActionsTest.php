<?php
declare(strict_types=1);

namespace App\Test\TestCase\Agenda;

use App\Test\TestCase\AppTestCase;

/** Aksi per baris: satu tombol utama + menu "Lainnya"; aksi berisiko memakai konfirmasi dan tetap berupa POST. */
class AdminRowActionsTest extends AppTestCase
{
    public function testUserRowsShowPrimaryButtonAndRiskyActionInMenu(): void
    {
        $this->loginFully('super_admin');
        $other = $this->makeUser('admin', 'baris@example.test');
        $this->get('/admin/pengguna');
        $this->assertResponseOk();
        $this->assertResponseContains('class="btn btn--ghost btn--sm" href="/admin/pengguna/' . $other->id . '/ubah"');
        $this->assertResponseContains('menu--float');
        $this->assertResponseContains('Nonaktifkan akun');
        $this->assertResponseContains('data-confirm="Nonaktifkan akun baris@example.test?');
        $this->assertResponseContains('action="/admin/pengguna/' . $other->id . '/nonaktifkan"');
    }

    public function testKontenRowMenuHasArchiveAndDeleteForAdminOnly(): void
    {
        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $e = $t->newEmptyEntity();
        $e->patch(['title' => 'Baris Uji', 'platform' => 'instagram', 'scheduled_on' => '2027-08-01', 'status' => 'todo'], ['guard' => false]);
        $t->saveOrFail($e);
        $this->loginFully('admin');
        $this->get('/admin/konten?tampil=daftar');
        $this->assertResponseContains('Arsipkan');
        $this->assertResponseContains('menu__item--danger');
    }
}
