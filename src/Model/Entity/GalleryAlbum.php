<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $description
 * @property \Cake\I18n\Date|null $event_date
 * @property string|null $agenda_slug
 * @property int|null $cover_photo_id
 * @property bool $published
 * @property int $version
 * @property \Cake\I18n\DateTime $created
 */
class GalleryAlbum extends Entity
{
    protected array $_accessible = ['*' => false, 'title' => true, 'description' => true, 'event_date' => true, 'agenda_slug' => true];
}
