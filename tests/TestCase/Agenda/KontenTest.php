<?php
declare(strict_types=1);

namespace App\Test\TestCase\Agenda;

use App\Test\TestCase\AppTestCase;
use Konten\Model\Entity\ContentItem;

class KontenTest extends AppTestCase
{
    private function item(string $title = 'Teaser Civil Run'): ContentItem
    {
        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $e = $t->newEmptyEntity();
        $e->patch(['title' => $title, 'platform' => 'instagram', 'scheduled_on' => '2027-08-01', 'status' => 'draft'], ['guard' => false]);

        $t->saveOrFail($e);

        return $t->get($e->id);
    }

    /** @return array<string, mixed> */
    private function data(array $over = []): array
    {
        return $over + ['title' => 'Konten Baru', 'platform' => 'tiktok', 'scheduled_on' => '2027-09-01', 'status' => 'idea', 'caption' => 'c'];
    }

    public function testAnonymousIsRedirected(): void
    {
        $this->get('/admin/konten');
        $this->assertRedirectContains('/admin/masuk');
    }

    public function testMedkomCanViewAndEditButNotCreateOrDelete(): void
    {
        $i = $this->item();
        $this->loginAs($this->makeUser('medkom'));
        $this->get('/admin/konten');
        $this->assertResponseOk();
        $this->assertResponseContains('Teaser Civil Run');
        $this->assertResponseNotContains('Tambah konten');
        $this->get('/admin/konten/baru');
        $this->assertResponseCode(403);
        $this->post('/admin/konten/baru', $this->data());
        $this->assertResponseCode(403);
        $this->post('/admin/konten/' . $i->id . '/hapus');
        $this->assertResponseCode(403);
        $this->post('/admin/konten/' . $i->id . '/ubah', $this->data(['title' => 'Diubah Medkom', 'status' => 'review', 'version' => $i->version]));
        $this->assertRedirect('/admin/konten');
        $row = $this->getTableLocator()->get('Konten.ContentItems')->get($i->id);
        $this->assertSame('Diubah Medkom', $row->title);
        $this->assertSame('review', $row->status);
        $this->assertSame(0, $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => 'Konten Baru'])->count());
    }

    public function testAdminCreatesValidatesAndSoftDeletes(): void
    {
        $this->loginFully('admin');
        $this->post('/admin/konten/baru', $this->data());
        $this->assertRedirect('/admin/konten');
        $this->post('/admin/konten/baru', $this->data(['platform' => 'facebook', 'status' => 'ngawur', 'scheduled_on' => 'x']));
        $this->assertResponseContains('Platform tidak valid');
        $this->assertResponseContains('Status tidak valid');
        $this->assertResponseContains('Tanggal tidak valid');
        $this->post('/admin/konten/baru', $this->data(['title' => 'Mass', 'deleted' => '2020-01-01', 'version' => 9, 'id' => 77]));
        $m = $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => 'Mass'])->firstOrFail();
        $this->assertNull($m->get('deleted'));
        $this->assertSame(1, $m->version);
        $this->assertNotSame(77, $m->id);
        $this->get('/admin/konten/' . $m->id . '/hapus');
        $this->assertResponseCode(405);
        $this->post('/admin/konten/' . $m->id . '/hapus');
        $this->get('/admin/konten');
        $this->assertResponseNotContains('Mass');
        $this->assertSame(1, $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => 'Mass'])->count());
    }

    public function testStaleVersionRejectedAndStatusFilterIsWhitelisted(): void
    {
        $this->loginFully('super_admin');
        $i = $this->item();
        $this->post('/admin/konten/' . $i->id . '/ubah', $this->data(['title' => 'Satu', 'version' => $i->version]));
        $this->post('/admin/konten/' . $i->id . '/ubah', $this->data(['title' => 'Dua basi', 'version' => $i->version]));
        $this->assertResponseContains('diubah pengguna lain');
        $this->assertSame('Satu', $this->getTableLocator()->get('Konten.ContentItems')->get($i->id)->title);
        $this->get('/admin/konten?status=' . rawurlencode("draft' OR 1=1 --"));
        $this->assertResponseOk();
        $this->assertResponseContains('Satu');
        $this->get('/admin/konten?status=published');
        $this->assertResponseNotContains('Satu');
    }
}
