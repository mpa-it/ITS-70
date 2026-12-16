<?php
declare(strict_types=1);

namespace Panitia\Service;

use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Seeder idempoten: hanya menambah yang belum ada (peran per slug; anggota per peran+nama). Tidak menimpa suntingan.
 * Sumber: halaman /panitia situs lama + tabel gelar di handoff. Pola gelar "Prof. ... S.T., M.T., Ph.D." di handoff
 * berarti awalan + nama + akhiran; hanya empat orang yang gelarnya tercatat. Enam lainnya SENGAJA tanpa gelar (TODO: konfirmasi).
 * Ejaan "Nur Bayyiti Monica Karena" mengikuti situs lama; handoff mencatat kemungkinan "Karina" - TODO konfirmasi.
 */
final class PanitiaSeeder
{
    use LocatorAwareTrait;

    /** @var list<array{string,string}> */
    public const ROLES = [
        ['pelindung', 'Pelindung'], ['penanggung-jawab', 'Penanggung Jawab'], ['ketua', 'Ketua'],
        ['wakil-ketua', 'Wakil Ketua'], ['sekretaris', 'Sekretaris'], ['bendahara', 'Bendahara'],
    ];

    /** @var list<array{string,string,?string,?string,?string}> peran, nama, awalan, akhiran, angkatan */
    public const MEMBERS = [
        ['pelindung', 'Dekan FTSPK ITS', null, null, null],
        ['pelindung', 'Wakil Dekan FTSPK ITS', null, null, null],
        ['penanggung-jawab', 'Harum Akhmad Zuhdi', null, null, 'S-32'],
        ['penanggung-jawab', 'Data Iranata', 'Prof.', 'S.T., M.T., Ph.D.', 'S-42'],
        ['penanggung-jawab', 'Gunawan Wibisono', null, null, 'S-51'],
        ['ketua', 'Hanif Setyo Nugroho', null, null, 'S-39'],
        ['wakil-ketua', 'Mohamad Bagus Ansori', 'Dr.', 'S.T., M.T.', 'S-51'],
        ['wakil-ketua', 'Ryan Faza Prasetyo', null, null, 'S-52'],
        ['sekretaris', 'Aniendhita Rizki Amalia', 'Dr.Eng.', 'S.T., M.T.', 'S-50'],
        ['sekretaris', 'Nur Bayyiti Monica Karena', null, null, 'S-58'],
        ['bendahara', 'Christie Veronica', null, null, 'S-47'],
        ['bendahara', 'Putu Tantri Kumala Sari', 'Dr.', 'S.T., M.T.', 'S-47'],
    ];

    /** @return int jumlah baris baru */
    public function run(): int
    {
        $added = 0;
        $roles = $this->fetchTable('Panitia.CommitteeRoles');
        /** @var array<string, int> $ids */
        $ids = [];
        foreach (self::ROLES as $i => [$slug, $name]) {
            $r = $roles->find()->where(['slug' => $slug])->first();
            if ($r === null) {
                $r = $roles->newEmptyEntity();
                $r->patch(['slug' => $slug, 'name' => $name, 'sort' => $i + 1], ['guard' => false]);
                $r = $roles->saveOrFail($r);
                $added++;
            }
            $ids[$slug] = (int)$r->get('id');
        }
        $members = $this->fetchTable('Panitia.CommitteeMembers');
        foreach (self::MEMBERS as $i => [$role, $name, $pre, $suf, $ang]) {
            if ($members->find()->where(['role_id' => ($ids[$role] ?? 0), 'name' => $name])->count() > 0) {
                continue;
            }
            $m = $members->newEmptyEntity();
            $m->patch(
                [
                    'role_id' => ($ids[$role] ?? 0),
                    'name' => $name,
                    'title_prefix' => $pre,
                    'title_suffix' => $suf,
                    'angkatan' => $ang,
                    'sort' => $i + 1,
                    'published' => true,
                ],
                ['guard' => false],
            );
            $members->saveOrFail($m);
            $added++;
        }

        return $added;
    }
}
