<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Berita. Status: draft (draf) → review (siap ditinjau) → published (terbit; hanya Super Admin/Admin).
 *
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string|null $excerpt
 * @property string|null $body
 * @property string|null $cover_file
 * @property string|null $cover_alt
 * @property string|null $agenda_slug
 * @property string $status
 * @property \Cake\I18n\DateTime|null $published_at
 * @property int|null $author_id
 * @property int $version
 * @property \Cake\I18n\DateTime $created
 * @property \Cake\I18n\DateTime $modified
 */
class NewsPost extends Entity
{
    public const STATUSES = ['draft' => 'Draf', 'review' => 'Siap ditinjau', 'published' => 'Terbit'];

    protected array $_accessible = [
        '*' => false,
        'title' => true, 'excerpt' => true, 'body' => true, 'cover_alt' => true, 'agenda_slug' => true,
    ];

    /** Ringkasan untuk kartu: kutipan bila ada, selain itu kalimat awal isi. */
    public function summary(int $max = 180): string
    {
        $t = trim((string)($this->excerpt ?: preg_replace('/\s+/', ' ', (string)$this->body)));

        return mb_strlen($t) > $max ? rtrim(mb_substr($t, 0, $max - 1)) . '…' : $t;
    }

    /** Perkiraan waktu baca (menit). */
    public function readingMinutes(): int
    {
        return max(1, (int)ceil(str_word_count(strip_tags((string)$this->body)) / 200));
    }
}
