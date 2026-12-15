<?php
declare(strict_types=1);

namespace Sponsorship\Controller;

use App\Controller\AppController;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use Sponsorship\Model\Entity\Sponsor;
use Sponsorship\Service\SponsorShowcase;

/** /mitra/{id}: catat klik (agregat, tanpa data pengunjung) lalu alihkan ke situs sponsor yang terdaftar. */
class MitraController extends AppController
{
    public function go(string $id): Response
    {
        $s = $this->fetchTable('Sponsorship.Sponsors')->find()->where(['id' => (int)$id, 'published' => true, 'deleted IS' => null])->first();
        if (!$s instanceof Sponsor || !$s->website || !preg_match('#^https?://#i', $s->website)) {
            throw new NotFoundException();
        }
        (new SponsorShowcase())->recordClick($s->id, (string)$this->request->getHeaderLine('User-Agent'));

        return $this->response->withStatus(302)->withLocation($s->website)->withHeader('Cache-Control', 'no-store')->withHeader('Referrer-Policy', 'origin');
    }
}
