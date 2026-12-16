<?php
declare(strict_types=1);

namespace Agenda\Model\Entity;

use Cake\I18n\Date;
use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $slug
 * @property int $seq
 * @property string $title
 * @property string $short_title
 * @property \Cake\I18n\Date $starts_on
 * @property \Cake\I18n\Date|null $ends_on
 * @property string|null $banner_file
 * @property string|null $banner_alt
 * @property string $banner_focus
 * @property string $venue
 * @property string|null $time_text
 * @property string|null $note
 * @property string|null $body
 * @property bool $is_peak
 * @property bool $published
 * @property int $version
 */
class Agenda extends Entity
{
    /**
     * Daftar putih mass-assignment: slug, seq, version, deleted tidak pernah dari input massal.
     */
    protected array $_accessible = [
        '*' => false,
        'title' => true, 'short_title' => true, 'starts_on' => true, 'ends_on' => true, 'venue' => true, 'time_text' => true,
        'note' => true, 'body' => true, 'is_peak' => true, 'published' => true, 'banner_alt' => true, 'banner_focus' => true,
    ];

    /** Posisi fokus banner (dipakai sebagai kelas CSS object-position; tanpa gaya sebaris). */
    public const FOCUS = ['top' => 'Atas', 'center' => 'Tengah', 'bottom' => 'Bawah'];

    public function date(): Date
    {
        return $this->starts_on;
    }

    /** Hari terakhir agenda: tanggal selesai bila diisi dan tidak mendahului tanggal mulai. */
    public function lastDay(): Date
    {
        $end = $this->ends_on ?? null;

        return $end instanceof Date && $end->greaterThan($this->starts_on) ? $end : $this->starts_on;
    }

    public function isMultiDay(): bool
    {
        return $this->lastDay()->greaterThan($this->starts_on);
    }

    /** Banner bawaan per agenda (webroot/photo/agenda/<slug>.webp) dari panitia; unggahan admin menggantikannya. */
    public const DEFAULT_BANNERS = ['bukber', 'halalbihalal', 'golf', 'civilcare', 'civilrun', 'ricec', 'talkshow', 'reunion'];

    /** Agenda tanpa foto khusus: pakai foto lain yang relevan (dasar nama di webroot/photo). */
    public const OTHER_BANNERS = ['sayembara-logo' => 'logo-sketsa', 'launching' => 'gerbang-civil'];

    /** @return array{src:string, small:string, og:string, custom:bool} URL banner (unggahan, bawaan, atau foto pengganti). */
    public function banner(): array
    {
        if ($this->banner_file) {
            $f = (string)$this->banner_file;

            return [
                'src' => '/uploads/agenda/' . $f,
                'small' => '/uploads/agenda/' . str_replace('.jpg', '-k.jpg', $f),
                'og' => '/uploads/agenda/' . $f,
                'custom' => true,
            ];
        }
        $base = in_array(
            $this->slug,
            self::DEFAULT_BANNERS,
            true,
        ) ? '/photo/agenda/' . $this->slug : '/photo/' . (self::OTHER_BANNERS[$this->slug] ?? 'gerbang-civil');

        return ['src' => $base . '.webp', 'small' => $base . '-k.webp', 'og' => $base . '.jpg', 'custom' => false];
    }

    public function focus(): string
    {
        $f = (string)($this->banner_focus ?? 'center');

        return isset(self::FOCUS[$f]) ? $f : 'center';
    }
}
