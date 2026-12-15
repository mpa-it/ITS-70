<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property int $album_id
 * @property string $file
 * @property string $thumb_file
 * @property int $width
 * @property int $height
 * @property string|null $caption
 * @property int $sort
 */
class GalleryPhoto extends Entity
{
    protected array $_accessible = ['*' => false, 'caption' => true, 'sort' => true];
}
