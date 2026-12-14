<?php
declare(strict_types=1);

namespace Agenda\Service;

use Agenda\Model\Entity\Agenda;
use Cake\I18n\Date;

/**
 * Status tiap agenda dihitung dari tanggal (bukan disimpan) agar tidak pernah basi:
 * done = sudah lewat; peak = puncak yang belum lewat; next = agenda terdekat berikutnya; soon = sisanya.
 */
final class AgendaTimeline
{
    public const LABEL = ['done' => 'Selesai', 'next' => 'Berikutnya', 'soon' => 'Segera', 'peak' => 'Puncak acara'];

    /**
     * @param iterable<\Agenda\Model\Entity\Agenda> $agendas terurut menurut tanggal
     * @return array<int, string> id agenda => status
     */
    public static function states(iterable $agendas, Date $today): array
    {
        $out = [];
        $nextTaken = false;
        foreach ($agendas as $a) {
            if ($a->starts_on->lessThan($today)) {
                $out[$a->id] = 'done';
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

    /** Berkas iCalendar (RFC 5545) satu agenda sehari penuh. UID stabil -> impor ulang tidak menggandakan. */
    public static function ics(Agenda $a, string $host, string $stamp): string
    {
        $esc = static fn(string $s): string => str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', "\;", '\\,', '\\n', '\\n'], $s);
        $end = $a->starts_on->addDays(1);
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
