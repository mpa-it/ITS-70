<?php
declare(strict_types=1);

namespace App\Controller;

use App\Site;
use Cake\Http\Response;

/** robots.txt dan sitemap.xml. Hanya halaman publik; area admin dan tautan bertanda tangan tidak diindeks. */
class SeoController extends AppController
{
    public function robots(): Response
    {
        if (Site::isStaging()) {
            return $this->response->withType('text/plain')->withStringBody("User-agent: *\nDisallow: /\n");
        }
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /sponsorship/proposal/\nAllow: /\n\nSitemap: " . Site::url() . "/sitemap.xml\n";

        return $this->response->withType('text/plain')->withStringBody($body);
    }

    public function sitemap(): Response
    {
        $paths = ['/', '/agenda', '/identitas-logo', '/sponsorship', '/panitia', '/privasi'];
        /** @var \Agenda\Model\Table\AgendasTable $agendas */
        $agendas = $this->fetchTable('Agenda.Agendas');
        foreach ($agendas->find('published')->all() as $a) {
            /** @var \Agenda\Model\Entity\Agenda $a */
            $paths[] = '/agenda/' . $a->slug;
        }
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($paths as $p) {
            $xml .= '  <url><loc>' . htmlspecialchars(Site::url() . $p, ENT_XML1) . "</loc></url>\n";
        }
        $xml .= "</urlset>\n";

        return $this->response->withType('xml')->withStringBody($xml);
    }
}
