<?php
declare(strict_types=1);

namespace Konten\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $title
 * @property string $platform
 * @property \Cake\I18n\Date $scheduled_on
 * @property string $status
 * @property string|null $agenda_slug
 * @property string|null $caption
 * @property string|null $notes
 * @property int $version
 */
class ContentItem extends Entity
{
    public const PLATFORMS = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'website' => 'Situs web', 'email' => 'E-mail'];
    public const STATUSES = ['idea' => 'Ide', 'draft' => 'Draf', 'review' => 'Ditinjau', 'scheduled' => 'Terjadwal', 'published' => 'Terbit'];

    protected array $_accessible = [
        '*' => false,
        'title' => true, 'platform' => true, 'scheduled_on' => true, 'status' => true, 'agenda_slug' => true, 'caption' => true, 'notes' => true,
    ];
}
