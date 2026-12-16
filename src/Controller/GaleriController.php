<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\GalleryAlbum;
use App\Service\Publikasi;
use Cake\Http\Exception\NotFoundException;

/** /galeri dan /galeri/{slug}. Hanya album terbit yang berisi foto. */
class GaleriController extends AppController
{
    public function index(): void
    {
        $albums = (new Publikasi())->albums();
        if ($albums === []) {
            throw new NotFoundException();
        }
        $this->viewBuilder()->setLayout('public');
        $this->set('albums', $albums);
    }

    public function view(string $slug): void
    {
        $a = $this->fetchTable('GalleryAlbums')->find()->where(['slug' => $slug, 'published' => true, 'deleted IS' => null])->first();
        $pub = new Publikasi();
        if (!$a instanceof GalleryAlbum) {
            throw new NotFoundException();
        }
        $photos = $pub->photos($a->id);
        if ($photos === []) {
            throw new NotFoundException();
        }
        $agenda = $a->agenda_slug ? $this->fetchTable('Agenda.Agendas')->find('published')->where(['slug' => $a->agenda_slug])->first() : null;
        $this->viewBuilder()->setLayout('public');
        $this->set([
            'album' => $a,
            'photos' => $photos,
            'agenda' => $agenda,
            'others' => array_values(array_filter($pub->albums(4), static fn(array $x): bool => $x['album']->id !== $a->id)),
        ]);
    }
}
