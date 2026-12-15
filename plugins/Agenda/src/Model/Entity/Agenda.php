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
        'title' => true, 'short_title' => true, 'starts_on' => true, 'venue' => true, 'time_text' => true,
        'note' => true, 'body' => true, 'is_peak' => true, 'published' => true,
    ];

    public function date(): Date
    {
        return $this->starts_on;
    }
}
