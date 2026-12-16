<?php
declare(strict_types=1);

namespace App\Test\TestCase\Agenda;

use Agenda\Model\Entity\Agenda;
use Agenda\Service\AgendaSeeder;
use App\Test\TestCase\AppTestCase;

class AgendaAdminTest extends AppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new AgendaSeeder())->run();
    }

    private function golf(): Agenda
    {
        return $this->getTableLocator()->get('Agenda.Agendas')->find()->where(['slug' => 'golf'])->firstOrFail();
    }

    public function testAnonymousAndMedkomCannotReachAgendaAdmin(): void
    {
        $this->get('/admin/agenda');
        $this->assertRedirectContains('/admin/masuk');
        $u = $this->makeUser('medkom');
        $this->loginAs($u);
        $this->get('/admin/agenda');
        $this->assertResponseCode(403);
        $this->post('/admin/agenda/' . $this->golf()->id . '/hapus');
        $this->assertResponseCode(403);
    }

    public function testAdminEditsAndSlugIsNotMassAssignable(): void
    {
        $this->loginFully('admin');
        $g = $this->golf();
        $this->get('/admin/agenda/' . $g->id . '/ubah');
        $this->assertResponseOk();
        $this->post('/admin/agenda/' . $g->id . '/ubah', [
            'title' => 'Civil Golf Edisi Uji', 'short_title' => 'Civil Golf', 'starts_on' => '2027-05-23', 'venue' => 'Lapangan Uji',
            'published' => 1, 'version' => $g->version, 'slug' => 'diretas', 'seq' => 99, 'deleted' => '2020-01-01',
        ]);
        $this->assertRedirect('/admin/agenda');
        $g2 = $this->golf();
        $this->assertSame('Civil Golf Edisi Uji', $g2->title);
        $this->assertSame('golf', $g2->slug);
        $this->assertSame(5, $g2->seq);
        $this->assertNull($this->getTableLocator()->get('Agenda.Agendas')->get($g->id)->get('deleted'));
        $this->assertSame($g->version + 1, $g2->version);
        $this->assertGreaterThan(0, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'agenda.updated'])->count());
    }

    public function testStaleVersionIsRejected(): void
    {
        $this->loginFully('admin');
        $g = $this->golf();
        $this->post('/admin/agenda/' . $g->id . '/ubah', [
            'title' => 'Pertama', 'short_title' => 'x', 'starts_on' => '2027-05-22', 'venue' => 'v', 'published' => 1, 'version' => $g->version,
        ]);
        $this->post('/admin/agenda/' . $g->id . '/ubah', [
            'title' => 'Kedua basi', 'short_title' => 'x', 'starts_on' => '2027-05-22', 'venue' => 'v', 'published' => 1, 'version' => $g->version,
        ]);
        $this->assertResponseOk();
        $this->assertResponseContains('diubah pengguna lain');
        $this->assertSame('Pertama', $this->golf()->title);
    }

    public function testInvalidInputIsRejectedAndDeleteIsSoftAndPostOnly(): void
    {
        $this->loginFully('super_admin');
        $g = $this->golf();
        $this->post('/admin/agenda/' . $g->id . '/ubah', [
            'title' => '', 'short_title' => 'x', 'starts_on' => 'bukan-tanggal', 'venue' => 'v', 'version' => $g->version,
        ]);
        $this->assertResponseOk();
        $this->assertSame('Civil Golf', $this->golf()->title);
        $this->get('/admin/agenda/' . $g->id . '/hapus');
        $this->assertResponseCode(405);
        $this->post('/admin/agenda/' . $g->id . '/hapus');
        $this->assertRedirect('/admin/agenda');
        $this->assertSame(1, $this->getTableLocator()->get('Agenda.Agendas')->find()->where(['slug' => 'golf'])->count(), 'baris tetap ada (hapus-lunak)');
        $this->get('/agenda/golf');
        $this->assertResponseCode(404);
    }
}
