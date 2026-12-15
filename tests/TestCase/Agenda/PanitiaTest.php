<?php
declare(strict_types=1);

namespace App\Test\TestCase\Agenda;

use App\Test\TestCase\AppTestCase;
use Panitia\Model\Entity\CommitteeMember;
use Panitia\Service\PanitiaSeeder;

class PanitiaTest extends AppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new PanitiaSeeder())->run();
    }

    private function member(string $name): CommitteeMember
    {
        return $this->getTableLocator()->get('Panitia.CommitteeMembers')->find()->where(['name' => $name])->firstOrFail();
    }

    public function testSeederIsIdempotentAndNeverOverwrites(): void
    {
        $t = $this->getTableLocator()->get('Panitia.CommitteeMembers');
        $this->assertSame(12, $t->find()->count());
        $m = $this->member('Hanif Setyo Nugroho');
        $m->patch(['title_prefix' => 'Ir.'], ['guard' => false]);
        $t->saveOrFail($m);
        $this->assertSame(0, (new PanitiaSeeder())->run());
        $this->assertSame('Ir.', $this->member('Hanif Setyo Nugroho')->title_prefix);
    }

    public function testPublicPageShowsRolesNamesAndOnlyKnownTitles(): void
    {
        $this->get('/panitia');
        $this->assertResponseOk();
        foreach (['Penanggung Jawab', 'Bendahara', 'Prof. Data Iranata, S.T., M.T., Ph.D.', 'Dr.Eng. Aniendhita Rizki Amalia, S.T., M.T.', 'Angkatan S-39'] as $s) {
            $this->assertResponseContains($s);
        }
        $this->assertResponseContains('Hanif Setyo Nugroho');
        $this->assertResponseNotContains('Ir. Harum', 'gelar tidak ditebak');
        $this->assertResponseNotContains('Dr. Hanif');
        $this->assertResponseNotContains('Sayembara');
    }

    public function testSixWithoutKnownTitleStayWithoutTitle(): void
    {
        $none = $this->getTableLocator()->get('Panitia.CommitteeMembers')->find()
            ->where(['title_prefix IS' => null, 'title_suffix IS' => null, 'angkatan IS NOT' => null])->count();
        $this->assertSame(6, $none);
    }

    public function testHiddenOrDeletedMembersAreNotPublic(): void
    {
        $t = $this->getTableLocator()->get('Panitia.CommitteeMembers');
        $m = $this->member('Ryan Faza Prasetyo');
        $m->set('published', false);
        $m->setAccess('published', true);
        $t->saveOrFail($m);
        $this->get('/panitia');
        $this->assertResponseNotContains('Ryan Faza Prasetyo');
    }

    public function testAdminCrudRulesAndAccessControl(): void
    {
        $this->get('/admin/panitia');
        $this->assertRedirectContains('/admin/masuk');
        $this->loginAs($this->makeUser('medkom'));
        $this->get('/admin/panitia');
        $this->assertResponseCode(403);
    }

    public function testAdminAddsEditsAndSoftDeletes(): void
    {
        $this->loginFully('admin');
        $roleId = (int)$this->getTableLocator()->get('Panitia.CommitteeRoles')->find()->where(['slug' => 'ketua'])->firstOrFail()->id;
        $this->post('/admin/panitia/baru', ['role_id' => $roleId, 'name' => 'Orang Baru', 'title_suffix' => 'S.T.', 'angkatan' => 'S-60', 'published' => 1, 'deleted' => '2020-01-01', 'sort' => 1]);
        $this->assertRedirect('/admin/panitia');
        $new = $this->member('Orang Baru');
        $this->assertNull($new->get('deleted'));
        $this->post('/admin/panitia/baru', ['role_id' => 9999, 'name' => 'X']);
        $this->assertResponseOk();
        $this->post('/admin/panitia/baru', ['role_id' => $roleId, 'name' => 'Y', 'angkatan' => 'salah']);
        $this->assertResponseContains('Format angkatan');
        $this->post('/admin/panitia/' . $new->id . '/ubah', ['role_id' => $roleId, 'name' => 'Orang Baru', 'title_prefix' => 'Dr.', 'title_suffix' => 'S.T.', 'angkatan' => 'S-60', 'published' => 1, 'version' => $new->version]);
        $this->assertSame('Dr. Orang Baru, S.T.', $this->member('Orang Baru')->fullName());
        $this->post('/admin/panitia/' . $new->id . '/ubah', ['role_id' => $roleId, 'name' => 'Basi', 'version' => $new->version]);
        $this->assertResponseContains('diubah pengguna lain');
        $this->get('/admin/panitia/' . $new->id . '/hapus');
        $this->assertResponseCode(405);
        $this->post('/admin/panitia/' . $new->id . '/hapus');
        $this->get('/panitia');
        $this->assertResponseNotContains('Orang Baru');
        $this->assertSame(1, $this->getTableLocator()->get('Panitia.CommitteeMembers')->find()->where(['name' => 'Orang Baru'])->count());
    }
}
