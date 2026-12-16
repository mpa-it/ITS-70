<?php
declare(strict_types=1);

namespace Agenda\Service;

use Agenda\Model\Entity\Agenda;
use Cake\I18n\Date;

/**
 * Status tiap agenda dihitung dari tanggal (bukan disimpan) agar tidak pernah basi:
 * done = sudah lewat; live = sedang berlangsung (hari ini di antara tanggal mulai & selesai, WIB);
 * peak = puncak yang belum mulai; next = agenda terdekat berikutnya; soon = sisanya.
 * Untuk pengunjung, status dikelompokkan menjadi tiga fase: Akan Datang, Sedang Berlangsung, Selesai.
 */
final class AgendaTimeline
{
    /** Label fase utama (chip status). */
    public const LABEL = ['done' => 'Selesai', 'live' => 'Sedang Berlangsung', 'next' => 'Akan Datang', 'soon' => 'Akan Datang', 'peak' => 'Akan Datang'];

    /** Penanda tambahan di samping fase. */
    public const BADGE = ['next' => 'Berikutnya', 'peak' => 'Puncak acara'];

    /** Fase (kunci filter publik) per status. */
    public const PHASE = ['done' => 'selesai', 'live' => 'berlangsung', 'next' => 'mendatang', 'soon' => 'mendatang', 'peak' => 'mendatang'];

    /**
     * @param iterable<\Agenda\Model\Entity\Agenda> $agendas terurut menurut tanggal
     * @return array<int, string> id agenda => status
     */
    public static function states(iterable $agendas, Date $today): array
    {
        $out = [];
        $nextTaken = false;
        foreach ($agendas as $a) {
            if ($a->lastDay()->lessThan($today)) {
                $out[$a->id] = 'done';
            } elseif (!$a->starts_on->greaterThan($today)) {
                $out[$a->id] = 'live';
            } elseif ($a->is_peak) {
                $out[$a->id] = 'peak';
            } elseif (!$nextTaken) {
                $out[$a->id] = 'next';
                $nextTaken = true;
            } else {
                $out[$a->id] = 'soon';
            }
        }

        return $out;
    }

    /**
     * Kemajuan rangkaian, seluruhnya dari data: jumlah agenda per fase, persentase selesai,
     * dan sisa hari menuju puncak (agenda bertanda puncak, atau agenda terakhir).
     *
     * @param list<\Agenda\Model\Entity\Agenda> $agendas terurut menurut tanggal
     * @param array<int, string> $states hasil states()
     * @return array{total:int, done:int, live:int, upcoming:int, percent:int, peak:?\Agenda\Model\Entity\Agenda, daysToPeak:?int, first:?\Cake\I18n\Date, timePercent:int}
     */
    public static function progress(array $agendas, array $states, Date $today): array
    {
        $total = count($agendas);
        $count = ['done' => 0, 'live' => 0, 'upcoming' => 0];
        $peak = null;
        foreach ($agendas as $a) {
            $st = $states[$a->id] ?? 'soon';
            $count[$st === 'done' ? 'done' : ($st === 'live' ? 'live' : 'upcoming')]++;
            if ($a->is_peak) {
                $peak = $a;
            }
        }
        $peak ??= $agendas[$total - 1] ?? null;
        $first = $agendas[0]->starts_on ?? null;
        $days = $peak !== null ? (int)$today->diffInDays($peak->starts_on, false) : null;
        // Kemajuan waktu: dari agenda pertama sampai hari puncak (0% sebelum agenda pertama dimulai).
        $timePct = 0;
        if ($first !== null && $peak !== null) {
            $span = max(1, (int)$first->diffInDays($peak->lastDay(), false));
            $gone = (int)$first->diffInDays($today, false);
            $timePct = (int)max(0, min(100, round($gone * 100 / $span)));
        }

        return [
            'total' => $total, 'done' => $count['done'], 'live' => $count['live'], 'upcoming' => $count['upcoming'],
            'percent' => $total > 0 ? (int)round(($count['done'] + $count['live'] * 0.5) * 100 / $total) : 0,
            'peak' => $peak, 'daysToPeak' => $days, 'first' => $first, 'timePercent' => $timePct,
        ];
    }

    /** Berkas iCalendar (RFC 5545) satu agenda sehari penuh. UID stabil -> impor ulang tidak menggandakan. */
    public static function ics(Agenda $a, string $host, string $stamp): string
    {
        $esc = static fn(string $s): string => str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', "\;", '\\,', '\\n', '\\n'], $s);
        $end = $a->lastDay()->addDays(1);
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Panitia 70th Teknik Sipil ITS//ID', 'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            'UID:agenda-' . $a->slug . '@' . $host,
            'DTSTAMP:' . $stamp,
            'DTSTART;VALUE=DATE:' . $a->starts_on->format('Ymd'),
            'DTEND;VALUE=DATE:' . $end->format('Ymd'),
            'SUMMARY:' . $esc($a->title),
            'LOCATION:' . $esc($a->venue),
            'DESCRIPTION:' . $esc('Rangkaian Goes to 70th Teknik Sipil ITS - Sambung Rasa Sambang Kampus.'),
            'END:VEVENT', 'END:VCALENDAR',
        ];

        return implode("\r\n", $lines) . "\r\n";
    }
}
