<?php
declare(strict_types=1);

namespace App\Controller;

use App\Model\Entity\NewsPost;
use App\Service\Publikasi;
use Cake\Http\Exception\NotFoundException;

/** /berita dan /berita/{slug}. Tidak ada isi terbit = 404 (menu juga tersembunyi). */
class BeritaController extends AppController
{
    private const PER_PAGE = 9;

    public function index(): void
    {
        $q = $this->fetchTable('NewsPosts')->find('public');
        $total = (clone $q)->count();
        if ($total === 0) {
            throw new NotFoundException();
        }
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min(max(1, (int)$this->request->getQuery('hal', 1)), $pages);
        $this->viewBuilder()->setLayout('public');
        $this->set([
            'posts' => $q->limit(self::PER_PAGE)->offset(($page - 1) * self::PER_PAGE)->all()->toList(),
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }

    public function view(string $slug): void
    {
        $post = $this->fetchTable('NewsPosts')->find('public')->where(['slug' => $slug])->first();
        if (!$post instanceof NewsPost) {
            throw new NotFoundException();
        }
        $pub = new Publikasi();
        $more = array_values(array_filter($pub->latestNews(4), static fn(NewsPost $p): bool => $p->id !== $post->id));
        $agenda = $post->agenda_slug ? $this->fetchTable('Agenda.Agendas')->find('published')->where(['slug' => $post->agenda_slug])->first() : null;
        $this->viewBuilder()->setLayout('public');
        $this->set(['post' => $post, 'more' => array_slice($more, 0, 3), 'agenda' => $agenda]);
    }
}
