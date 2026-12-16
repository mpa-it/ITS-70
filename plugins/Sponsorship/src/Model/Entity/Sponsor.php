<?php
declare(strict_types=1);

namespace Sponsorship\Model\Entity;

use Cake\ORM\Entity;

/**
 * Sponsor yang sudah sepakat (etalase). Penempatan logo mengikuti tabel benefit paket.
 *
 * @property int $id
 * @property string $name
 * @property string|null $website
 * @property string $package_slug
 * @property string|null $agenda_slugs
 * @property string|null $logo_file
 * @property int|null $lead_id
 * @property bool $published
 * @property int $sort
 * @property int $version
 */
class Sponsor extends Entity
{
    /**
     * Aturan tampil per paket (dari tabel benefit): ukuran logo di beranda, tampil di semua agenda, jumlah agenda pilihan.
     *
     * @var array<string, array{size:string, all:bool, max:int}>
     */
    public const RULES = [
        'diamond' => ['size' => 'xl', 'all' => true, 'max' => 0],
        'platinum' => ['size' => 'l', 'all' => true, 'max' => 0],
        'gold' => ['size' => 'm', 'all' => false, 'max' => 3],
        'silver' => ['size' => 'm', 'all' => false, 'max' => 2],
        'bronze' => ['size' => 's', 'all' => false, 'max' => 1],
        'sahabat' => ['size' => 's', 'all' => false, 'max' => 0],
        'kawan' => ['size' => 'name', 'all' => false, 'max' => 0],
    ];

    protected array $_accessible = [
        '*' => false,
        'name' => true, 'website' => true, 'package_slug' => true, 'agenda_slugs' => true, 'lead_id' => true, 'published' => true, 'sort' => true,
    ];

    /** @return list<string> */
    public function agendaList(): array
    {
        return array_values(array_filter(explode(',', (string)$this->agenda_slugs), static fn(string $s): bool => $s !== ''));
    }

    public function size(): string
    {
        return self::RULES[$this->package_slug]['size'] ?? 's';
    }

    public function onAllAgendas(): bool
    {
        return self::RULES[$this->package_slug]['all'] ?? false;
    }
}
