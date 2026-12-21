<?php
declare(strict_types=1);

namespace Konten\Model\Entity;

use Cake\I18n\Date;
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
 * @property string|null $topic
 * @property int|null $pillar_id
 * @property string|null $sub_pillar
 * @property string|null $channels
 * @property string|null $format_detail
 * @property string|null $pic_ids
 * @property string|null $cta
 * @property string|null $revision_notes
 * @property string|null $link_draft
 * @property string|null $link_ref
 * @property string|null $link_published
 * @property string|null $import_key
 * @property int $version
 * @property \Cake\I18n\DateTime|null $archived
 */
class ContentItem extends Entity
{
    /** Platform utama (kolom lama, diturunkan otomatis dari kanal bila tidak diisi). */
    public const PLATFORMS = [
        'instagram' => 'Instagram', 'tiktok' => 'TikTok', 'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp',
        'website' => 'Situs web', 'email' => 'E-mail', 'multi' => 'Multi-kanal',
    ];

    /** Alur status (urutan tampil). 'draft' dipertahankan untuk data lama, berlabel "Dikerjakan". */
    public const STATUSES = [
        'idea' => 'Ide', 'todo' => 'Belum mulai', 'draft' => 'Dikerjakan', 'review' => 'Ditinjau',
        'scheduled' => 'Terjadwal', 'published' => 'Terbit', 'postponed' => 'Ditunda',
    ];

    /** Kanal (sama dengan kode di ekspor kalender lama). */
    public const CHANNELS = [
        'FEED' => 'IG Feed', 'STORY' => 'IG Story', 'REELS' => 'Reels', 'TIKTOK' => 'TikTok', 'YT' => 'YouTube',
        'WA' => 'WhatsApp', 'EMAIL' => 'E-mail', 'WEB' => 'Situs web', 'ALLIN' => 'Semua kanal',
    ];

    /** Kanal -> platform utama. */
    public const CHANNEL_PLATFORM = [
        'FEED' => 'instagram', 'STORY' => 'instagram', 'REELS' => 'instagram', 'TIKTOK' => 'tiktok', 'YT' => 'youtube',
        'WA' => 'whatsapp', 'EMAIL' => 'email', 'WEB' => 'website', 'ALLIN' => 'multi',
    ];

    protected array $_accessible = [
        '*' => false,
        'title' => true, 'platform' => true, 'scheduled_on' => true, 'status' => true, 'agenda_slug' => true, 'caption' => true, 'notes' => true,
        'topic' => true, 'pillar_id' => true, 'sub_pillar' => true, 'channels' => true, 'format_detail' => true, 'pic_ids' => true,
        'cta' => true, 'revision_notes' => true, 'link_draft' => true, 'link_ref' => true, 'link_published' => true,
    ];

    /** @return list<string> */
    public function channelList(): array
    {
        return array_values(array_filter(explode(',', (string)$this->channels), static fn(string $c): bool => isset(self::CHANNELS[$c])));
    }

    /** @return list<int> */
    public function picIdList(): array
    {
        return array_values(array_map('intval', array_filter(explode(',', (string)$this->pic_ids), static fn(string $v): bool => ctype_digit($v))));
    }

    /** Lewat tanggal tetapi belum terbit/ditunda. */
    public function isOverdue(Date $today): bool
    {
        return $this->scheduled_on->lessThan($today) && !in_array($this->status, ['published', 'postponed'], true);
    }
}
