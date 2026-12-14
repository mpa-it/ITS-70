<?php
declare(strict_types=1);

namespace Sponsorship\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property int $price_idr
 * @property int $sort
 * @property bool $published
 * @property int $version
 */
class SponsorPackage extends Entity
{
    protected array $_accessible = ['*' => false, 'name' => true, 'price_idr' => true, 'published' => true];

    /** "Rp 300 jt" / "Rp 5 jt" (kelipatan juta) atau "Rp 1.250.000" bila bukan kelipatan juta. */
    public function priceLabel(): string
    {
        if ($this->price_idr % 1000000 === 0) {
            return 'Rp ' . number_format((int)($this->price_idr / 1000000), 0, ',', '.') . ' jt';
        }

        return 'Rp ' . number_format($this->price_idr, 0, ',', '.');
    }
}
