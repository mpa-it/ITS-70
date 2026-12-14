<?php
declare(strict_types=1);

namespace Sponsorship\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $code
 * @property string $grp
 * @property string $label
 * @property string $cells
 * @property int $sort
 */
class SponsorBenefitRow extends Entity
{
    protected array $_accessible = ['*' => false, 'label' => true, 'cells' => true];

    /** @return array<string, string> slug paket => isi sel */
    public function cellMap(): array
    {
        $d = json_decode($this->cells, true);
        $out = [];
        if (is_array($d)) {
            foreach ($d as $k => $v) {
                $out[(string)$k] = (string)$v;
            }
        }

        return $out;
    }
}
