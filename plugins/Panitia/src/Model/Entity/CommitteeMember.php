<?php
declare(strict_types=1);

namespace Panitia\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property int $role_id
 * @property string $name
 * @property string|null $title_prefix
 * @property string|null $title_suffix
 * @property string|null $angkatan
 * @property int $sort
 * @property bool $published
 * @property int $version
 */
class CommitteeMember extends Entity
{
    /**
     * role_id/sort/version/deleted tidak dapat diisi massal.
     */
    protected array $_accessible = [
        '*' => false,
        'name' => true, 'title_prefix' => true, 'title_suffix' => true, 'angkatan' => true, 'published' => true,
    ];

    /** Nama dengan gelar apa adanya (tidak pernah menambah gelar yang tidak tercatat). */
    public function fullName(): string
    {
        $prefix = trim((string)$this->title_prefix);
        $suffix = trim((string)$this->title_suffix);

        return trim(($prefix !== '' ? $prefix . ' ' : '') . $this->name . ($suffix !== '' ? ', ' . $suffix : ''));
    }

    public function hasTitle(): bool
    {
        return trim((string)$this->title_prefix) !== '' || trim((string)$this->title_suffix) !== '';
    }
}
