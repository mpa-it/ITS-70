<?php
declare(strict_types=1);

namespace App\Test\TestCase\Core;

use Agenda\Service\AgendaSeeder;
use App\Test\TestCase\AppTestCase;

class LegalSeoTest extends AppTestCase
{
    public function testPrivacyPage(): void
    {
        $this->get('/privasi');
        $this->assertResponseOk();
        $this->assertResponseContains('UU No. 27');
        $this->assertResponseNotContains('Sayembara');
        $this->assertResponseNotContains('TODO');
    }

    public function testRobotsHidesAdminAndSignedLinks(): void
    {
        $this->get('/robots.txt');
        $this->assertResponseOk();
        $this->assertResponseContains('Disallow: /admin');
        $this->assertResponseContains('Disallow: /sponsorship/proposal/');
        $this->assertResponseContains('/sitemap.xml');
    }

    public function testSitemapListsPublicPagesOnly(): void
    {
        (new AgendaSeeder())->run();
        $this->get('/sitemap.xml');
        $this->assertResponseOk();
        $this->assertResponseContains('https://www.tekniksipilits70th.com/agenda/civilrun');
        $this->assertResponseContains('/identitas-logo');
        $this->assertResponseNotContains('/admin');
    }
}
