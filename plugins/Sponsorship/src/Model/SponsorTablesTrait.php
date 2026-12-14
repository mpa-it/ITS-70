<?php
declare(strict_types=1);

namespace Sponsorship\Model;

use Cake\ORM\Locator\LocatorAwareTrait;
use LogicException;
use Sponsorship\Model\Entity\SponsorBenefitRow;
use Sponsorship\Model\Entity\SponsorPackage;
use Sponsorship\Model\Table\SponsorLeadsTable;

/** Akses bertipe ke tabel Sponsorship (PHPStan level 8 tanpa baseline). */
trait SponsorTablesTrait
{
    use LocatorAwareTrait;

    protected function leads(): SponsorLeadsTable
    {
        $t = $this->fetchTable('Sponsorship.SponsorLeads');
        if (!$t instanceof SponsorLeadsTable) {
            throw new LogicException('SponsorLeadsTable tidak terdaftar.');
        }

        return $t;
    }

    /** @return list<\Sponsorship\Model\Entity\SponsorPackage> */
    protected function packages(): array
    {
        $out = [];
        foreach ($this->fetchTable('Sponsorship.SponsorPackages')->find()->where(['published' => true])->orderBy(['sort' => 'ASC'])->all() as $p) {
            if ($p instanceof SponsorPackage) {
                $out[] = $p;
            }
        }

        return $out;
    }

    /** @return list<\Sponsorship\Model\Entity\SponsorBenefitRow> */
    protected function benefitRows(): array
    {
        $out = [];
        foreach ($this->fetchTable('Sponsorship.SponsorBenefitRows')->find()->orderBy(['sort' => 'ASC'])->all() as $r) {
            if ($r instanceof SponsorBenefitRow) {
                $out[] = $r;
            }
        }

        return $out;
    }
}
