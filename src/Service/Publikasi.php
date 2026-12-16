<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\GalleryAlbum;
use App\Model\Entity\GalleryPhoto;
use App\Model\Entity\NewsPost;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\ORM\Query\SelectQuery;

/**
 * Berita & Galeri untuk situs publik. Menu dan seksi hanya muncul bila sudah ada isi terbit.
 */
final class Publikasi
{
    use LocatorAwareTrait;

    /**
     * @var array<string, bool>
     */
    private static array $memo = [];

    public function hasNews(): bool
    {
        return self::$memo['news'] ??= $this->fetchTable('NewsPosts')->find('public')->count() > 0;
    }

    public function hasGallery(): bool
    {
        return self::$memo['gallery'] ??= $this->albumsQuery()->count() > 0;
    }

    /** @return list<\App\Model\Entity\NewsPost> */
    public function latestNews(int $n, ?string $agendaSlug = null): array
    {
        $q = $this->fetchTable('NewsPosts')->find('public')->limit($n);
        if ($agendaSlug !== null) {
            $q->where(['agenda_slug' => $agendaSlug]);
        }
        $out = [];
        foreach ($q->all() as $p) {
            if ($p instanceof NewsPost) {
                $out[] = $p;
            }
        }

        return $out;
    }

    /**
     * Album terbit yang memiliki foto, terbaru dulu, beserta sampul dan jumlah foto.
     *
     * @return list<array{album:\App\Model\Entity\GalleryAlbum, cover:\App\Model\Entity\GalleryPhoto|null, count:int}>
     */
    public function albums(?int $n = null, ?string $agendaSlug = null): array
    {
        $q = $this->albumsQuery();
        if ($agendaSlug !== null) {
            $q->where(['GalleryAlbums.agenda_slug' => $agendaSlug]);
        }
        if ($n !== null) {
            $q->limit($n);
        }
        $out = [];
        foreach ($q->all() as $a) {
            if ($a instanceof GalleryAlbum) {
                $out[] = ['album' => $a, 'cover' => $this->cover($a), 'count' => $this->photoCount($a->id)];
            }
        }

        return $out;
    }

    /** @return list<\App\Model\Entity\GalleryPhoto> */
    public function photos(int $albumId): array
    {
        $out = [];
        foreach (
            $this->fetchTable('GalleryPhotos')->find()->where([
            'album_id' => $albumId,
            'deleted IS' => null,
            ])->orderBy(['sort' => 'ASC', 'id' => 'ASC'])->all() as $p
        ) {
            if ($p instanceof GalleryPhoto) {
                $out[] = $p;
            }
        }

        return $out;
    }

    public function cover(GalleryAlbum $a): ?GalleryPhoto
    {
        $t = $this->fetchTable('GalleryPhotos');
        $p = $a->cover_photo_id ? $t->find()->where(['id' => $a->cover_photo_id, 'album_id' => $a->id, 'deleted IS' => null])->first() : null;
        $p ??= $t->find()->where(['album_id' => $a->id, 'deleted IS' => null])->orderBy(['sort' => 'ASC', 'id' => 'ASC'])->first();

        return $p instanceof GalleryPhoto ? $p : null;
    }

    public function photoCount(int $albumId): int
    {
        return $this->fetchTable('GalleryPhotos')->find()->where(['album_id' => $albumId, 'deleted IS' => null])->count();
    }

    /** @return \Cake\ORM\Query\SelectQuery<\Cake\Datasource\EntityInterface> */
    private function albumsQuery(): SelectQuery
    {
        $photos = $this->fetchTable('GalleryPhotos')->find()->select(['album_id'])->where(['deleted IS' => null]);

        return $this->fetchTable('GalleryAlbums')->find()
            ->where(['GalleryAlbums.published' => true, 'GalleryAlbums.deleted IS' => null, 'GalleryAlbums.id IN' => $photos])
            ->orderBy(['GalleryAlbums.event_date' => 'DESC', 'GalleryAlbums.id' => 'DESC']);
    }

    /** Hanya untuk uji: kosongkan memo antar-permintaan. */
    public static function reset(): void
    {
        self::$memo = [];
    }
}
