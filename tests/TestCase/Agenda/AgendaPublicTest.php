<?php
declare(strict_types=1);

namespace App\Test\TestCase\Agenda;

use Agenda\Service\AgendaSeeder;
use Agenda\Service\AgendaTimeline;
use App\Service\Clock;
use App\Test\TestCase\AppTestCase;
use Cake\I18n\Date;
use Cake\I18n\DateTime;

class AgendaPublicTest extends AppTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (new AgendaSeeder())->run();
    }

    public function testSeederIsIdempotentAndNeverOverwritesEdits(): void
    {
        $t = $this->getTableLocator()->get('Agenda.Agendas');
        $this->assertSame(10, $t->find()->count());
        $row = $t->find()->where(['slug' => 'golf'])->firstOrFail();
        $row->patch(['venue' => 'Lapangan Uji'], ['guard' => false]);
        $t->saveOrFail($row);
        $this->assertSame(0, (new AgendaSeeder())->run());
        $this->assertSame(10, $t->find()->count());
        $this->assertSame('Lapangan Uji', $t->find()->where(['slug' => 'golf'])->firstOrFail()->venue);
    }

    public function testHomeRendersTimelineColourLogoAndNoInlineCode(): void
    {
        $this->get('/');
        $this->assertResponseOk();
        $this->assertResponseContains('Satu rangkaian, satu <em>lengkung</em>');
        $this->assertResponseContains('<title>Goes to 70th Teknik Sipil ITS · Sambung Rasa Sambang Kampus · 1957–2027</title>');
        $this->assertResponseContains('ITS Ultra Maraton x Civil Run');
        $this->assertResponseContains('/logo/logo-color.svg');
        $this->assertResponseContains('href="/agenda/civilrun"');
        $body = (string)$this->_response->getBody();
        $this->assertDoesNotMatchRegularExpression('/\sstyle="/i', $body);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/i', $body);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)/i', $body);
        $this->assertStringNotContainsString('href="/sayembara"', $body, 'riwayat agenda saja, bukan fitur sayembara');
    }

    public function testAgendaPageAndCalendarFile(): void
    {
        $this->get('/agenda/civilrun');
        $this->assertResponseOk();
        $this->assertResponseContains('ITS Ultra Maraton x Civil Run');
        $this->assertResponseContains('19 September 2027');
        $this->get('/agenda/civilrun/kalender.ics');
        $this->assertResponseOk();
        $this->assertContentType('text/calendar');
        $this->assertResponseContains('DTSTART;VALUE=DATE:20270919');
        $this->assertResponseContains('UID:agenda-civilrun@');
    }

    public function testUnknownUnpublishedAndDeletedAreNotFound(): void
    {
        $this->get('/agenda/tidak-ada');
        $this->assertResponseCode(404);
        $t = $this->getTableLocator()->get('Agenda.Agendas');
        $a = $t->find()->where(['slug' => 'golf'])->firstOrFail();
        $a->set('published', false);
        $a->setAccess('published', true);
        $t->saveOrFail($a);
        $this->get('/agenda/golf');
        $this->assertResponseCode(404);
        $b = $t->find()->where(['slug' => 'bukber'])->firstOrFail();
        $b->set('deleted', Clock::now());
        $t->saveOrFail($b);
        $this->get('/agenda/bukber');
        $this->assertResponseCode(404);
        $this->get('/');
        $this->assertResponseNotContains('href="/agenda/bukber"');
    }

    public function testTimelineShowsTimeWithHonestFallback(): void
    {
        $this->get('/');
        $this->assertResponseContains('Waktu diumumkan panitia');
        $t = $this->getTableLocator()->get('Agenda.Agendas');
        $row = $t->find()->where(['slug' => 'golf'])->firstOrFail();
        $row->patch(['time_text' => '08.00 - 12.00 WIB'], ['guard' => false]);
        $t->saveOrFail($row);
        $this->get('/');
        $this->assertResponseContains('08.00 - 12.00 WIB');
        $this->get('/agenda/golf');
        $this->assertResponseContains('Waktu</dt><dd>08.00 - 12.00 WIB</dd>');
    }

    public function testAgendaIndexListsAllAndFiltersWithWhitelist(): void
    {
        $this->get('/agenda');
        $this->assertResponseOk();
        $this->assertResponseContains('Rangkaian <em>Agenda</em> 70th');
        $this->assertResponseContains('href="/agenda/civilrun"');
        $this->assertResponseContains('/agenda/reunion/kalender.ics');
        $this->assertResponseContains('aria-current="page">Semua');
        $this->get('/agenda?tampil=selesai');
        $this->assertResponseOk();
        $this->assertResponseContains('aria-current="page">Selesai');
        $this->get('/agenda?tampil=<script>');
        $this->assertResponseOk();
        $this->assertResponseNotContains('<script>');
        $this->assertResponseContains('aria-current="page">Semua');
    }

    public function testPastAgendasStayAsFinishedHistoryWithoutSayembaraFeature(): void
    {
        Clock::freeze(new DateTime('2026-12-16 03:00:00', 'UTC'));
        $this->get('/agenda/launching');
        $this->assertResponseOk();
        $this->assertResponseContains('Agenda ini telah terlaksana');
        $this->assertResponseContains('chip--done');
        $this->assertResponseNotContains('kalender.ics" download>Simpan');
        $this->assertResponseNotContains('Cara mengikuti');
        $this->get('/agenda/sayembara-logo');
        $this->assertResponseOk();
        $this->assertResponseContains('Agenda 01 dari 10');
        $this->assertResponseContains('1 November 2026 – Senin, 30 November 2026');
        $this->get('/agenda?tampil=selesai');
        $this->assertResponseContains('Sayembara Logo 70th');
        $this->assertResponseContains('Soft Launching Logo 70th');
        $this->assertResponseNotContains('class="tl__link" href="/agenda/bukber"');
        $this->get('/sayembara');
        $this->assertResponseCode(404);
        Clock::freeze(null);
    }

    public function testStatesAreDerivedFromTheDate(): void
    {
        $list = $this->getTableLocator()->get('Agenda.Agendas')->find('published')->all()->toList();
        $s = AgendaTimeline::states($list, new Date('2027-03-01'));
        $byslug = [];
        foreach ($list as $a) {
            $byslug[$a->slug] = $s[$a->id];
        }
        $this->assertSame('done', $byslug['bukber']);
        $this->assertSame('next', $byslug['halalbihalal']);
        $this->assertSame('soon', $byslug['golf']);
        $this->assertSame('peak', $byslug['reunion']);
        $after = AgendaTimeline::states($list, new Date('2027-12-01'));
        $this->assertSame(['done'], array_values(array_unique($after)));
    }
}
