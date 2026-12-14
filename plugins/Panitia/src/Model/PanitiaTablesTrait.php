<?php
declare(strict_types=1);

namespace Panitia\Model;

use Cake\ORM\Locator\LocatorAwareTrait;
use LogicException;
use Panitia\Model\Entity\CommitteeMember;
use Panitia\Model\Entity\CommitteeRole;
use Panitia\Model\Table\CommitteeMembersTable;

trait PanitiaTablesTrait
{
    use LocatorAwareTrait;

    protected function members(): CommitteeMembersTable
    {
        $t = $this->fetchTable('Panitia.CommitteeMembers');
        if (!$t instanceof CommitteeMembersTable) {
            throw new LogicException('CommitteeMembersTable tidak terdaftar.');
        }

        return $t;
    }

    /** @return array<int, \Panitia\Model\Entity\CommitteeRole> id => peran (terurut) */
    protected function roles(): array
    {
        $out = [];
        foreach ($this->fetchTable('Panitia.CommitteeRoles')->find()->orderBy(['sort' => 'ASC'])->all() as $r) {
            if ($r instanceof CommitteeRole) {
                $out[$r->id] = $r;
            }
        }

        return $out;
    }

    /**
     * @param bool $publishedOnly hanya yang terbit (publik)
     * @return array<int, list<\Panitia\Model\Entity\CommitteeMember>> role_id => anggota (terurut)
     */
    protected function membersByRole(bool $publishedOnly): array
    {
        $q = $this->members()->find()->where(['deleted IS' => null])->orderBy(['sort' => 'ASC', 'id' => 'ASC']);
        if ($publishedOnly) {
            $q->where(['published' => true]);
        }
        $out = [];
        foreach ($q->all() as $m) {
            if ($m instanceof CommitteeMember) {
                $out[$m->role_id][] = $m;
            }
        }

        return $out;
    }
}
