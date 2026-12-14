<?php
declare(strict_types=1);

namespace App\Test\TestCase\Agenda;

use App\Service\Settings;
use App\Test\TestCase\AppTestCase;

class IdentitasLogoTest extends AppTestCase
{
    public function testPublicPageShowsVariantsAndDownloadsWithoutTodoText(): void
    {
        $this->get('/identitas-logo');
        $this->assertResponseOk();
        $this->assertResponseContains('/logo/unduh/70th-logo-berwarna.svg');
        $this->assertResponseContains('/logo/unduh/70th-ikon-berwarna.png');
        $this->assertResponseNotContains('TODO');
        $this->assertResponseNotContains('Ruang bebas:');
        $this->assertResponseNotContains('Karya <strong>');
    }

    public function testMeaningAndWinnerAppearOnlyWhenSetAndFlagged(): void
    {
        $s = new Settings();
        $s->set('logo.meaning', 'Makna uji.', null);
        $s->set('logo.winner_name', 'Pembuat Uji', null);
        $this->get('/identitas-logo');
        $this->assertResponseContains('Makna uji.');
        $this->assertResponseNotContains('Pembuat Uji');

        $s->setFlag('feature.logo_winner', true, null);
        $s->setFlag('feature.logo_rules', true, null);
        $this->get('/identitas-logo');
        $this->assertResponseContains('Pembuat Uji');
        $this->assertResponseContains('Ruang bebas:');
    }

    public function testOldLogoUrlsRedirectPermanently(): void
    {
        foreach (['/logo' => '/identitas-logo', '/logo/apa-saja' => '/identitas-logo', '/masuk' => '/', '/akun' => '/'] as $from => $to) {
            $this->get($from);
            $this->assertResponseCode(301);
            $this->assertRedirectContains($to);
        }
    }

    public function testAnonymousIsRedirected(): void
    {
        $this->get('/admin/identitas-logo');
        $this->assertRedirectContains('/admin/masuk');
    }

    public function testMedkomIsForbidden(): void
    {
        $this->loginFully('medkom');
        $this->get('/admin/identitas-logo');
        $this->assertResponseCode(403);
    }

    public function testAdminSavesEscapedText(): void
    {
        $this->loginFully('admin');
        $this->enableCsrfToken();
        $this->post('/admin/identitas-logo', ['logo_meaning' => '<script>x</script>', 'logo_winner_name' => '', 'logo_winner_credit' => '']);
        $this->assertRedirectContains('/admin/identitas-logo');
        $this->get('/identitas-logo');
        $this->assertResponseNotContains('<script>x</script>');
        $this->assertResponseContains('&lt;script&gt;x&lt;/script&gt;');
    }
}
