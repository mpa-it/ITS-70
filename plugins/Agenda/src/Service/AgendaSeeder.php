<?php
declare(strict_types=1);

namespace Agenda\Service;

use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Seeder idempoten: hanya MENAMBAH slug yang belum ada; tidak pernah menimpa atau menghapus
 * (suntingan admin aman). Tanggal berasal dari situs lama (handoff); lokasi "Diumumkan panitia" = belum ada data.
 */
final class AgendaSeeder
{
    use LocatorAwareTrait;

    /** @var list<array{slug:string,seq:int,title:string,short:string,date:string,end?:string,venue:string,note:?string,peak:bool}> */
    public const DATA = [
        [
            'slug' => 'sayembara-logo',
            'seq' => 1,
            'title' => 'Sayembara Logo 70th',
            'short' => 'Sayembara Logo',
            'date' => '2026-11-01',
            'end' => '2026-11-30',
            'venue' => 'Daring, melalui kanal resmi panitia',
            'note' => 'Logo terpilih: "The Connecting Span".',
            'peak' => false,
        ],
        [
            'slug' => 'launching',
            'seq' => 2,
            'title' => 'Soft Launching Logo 70th',
            'short' => 'Soft Launching Logo 70th',
            'date' => '2026-12-13',
            'venue' => 'Civil Expo',
            'note' => 'Pengumuman pemenang dan peluncuran logo resmi di Civil Expo.',
            'peak' => false,
        ],
        [
            'slug' => 'bukber',
            'seq' => 3,
            'title' => 'Civil Bukber',
            'short' => 'Civil Bukber',
            'date' => '2027-02-20',
            'venue' => 'Diumumkan panitia',
            'note' => null,
            'peak' => false,
        ],
        [
            'slug' => 'halalbihalal',
            'seq' => 4,
            'title' => 'Halal Bihalal',
            'short' => 'Halal Bihalal',
            'date' => '2027-03-19',
            'venue' => 'Diumumkan panitia',
            'note' => null,
            'peak' => false,
        ],
        [
            'slug' => 'golf',
            'seq' => 5,
            'title' => 'Civil Golf',
            'short' => 'Civil Golf',
            'date' => '2027-05-22',
            'venue' => 'Diumumkan panitia',
            'note' => null,
            'peak' => false,
        ],
        [
            'slug' => 'civilcare',
            'seq' => 6,
            'title' => 'Baksos (Civil Care)',
            'short' => 'Baksos (Civil Care)',
            'date' => '2027-08-28',
            'venue' => 'Diumumkan panitia',
            'note' => null,
            'peak' => false,
        ],
        [
            'slug' => 'civilrun',
            'seq' => 7,
            'title' => 'ITS Ultra Maraton x Civil Run',
            'short' => 'ITS Ultra Maraton x Civil Run',
            'date' => '2027-09-19',
            'venue' => 'Diumumkan panitia',
            'note' => null,
            'peak' => false,
        ],
        [
            'slug' => 'ricec',
            'seq' => 8,
            'title' => 'RICEC 2027',
            'short' => 'RICEC 2027',
            'date' => '2027-10-05',
            'venue' => 'Diumumkan panitia',
            'note' => 'Resilient Infrastructure & Civil Engineering Conference · ITS × NTU Taiwan',
            'peak' => false,
        ],
        [
            'slug' => 'talkshow',
            'seq' => 9,
            'title' => 'Talkshow Roadmap 100 Tahun Teknik Sipil',
            'short' => 'Talkshow Roadmap 100 Tahun',
            'date' => '2027-11-19',
            'venue' => 'Diumumkan panitia',
            'note' => null,
            'peak' => false,
        ],
        [
            'slug' => 'reunion',
            'seq' => 10,
            'title' => 'Puncak 70 Th Teknik Sipil ITS · Civil Reunion',
            'short' => 'Puncak 70 Th Teknik Sipil ITS',
            'date' => '2027-11-20',
            'venue' => 'Graha ITS, Surabaya',
            'note' => null,
            'peak' => true,
        ],
    ];

    /** @return int jumlah baris baru */
    public function run(): int
    {
        $t = $this->fetchTable('Agenda.Agendas');
        $added = 0;
        foreach (self::DATA as $d) {
            if ($t->find()->where(['slug' => $d['slug']])->count() > 0) {
                continue;
            }
            $e = $t->newEmptyEntity();
            $e->patch(['slug' => $d['slug'], 'seq' => $d['seq'], 'title' => $d['title'], 'short_title' => $d['short'],
                'starts_on' => $d['date'], 'ends_on' => $d['end'] ?? null, 'venue' => $d['venue'], 'note' => $d['note'], 'is_peak' => $d['peak'],
                'published' => true], ['guard' => false]);
            $t->saveOrFail($e);
            $added++;
        }

        return $added;
    }
}
