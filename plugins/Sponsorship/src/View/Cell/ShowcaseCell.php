<?php
declare(strict_types=1);

namespace Sponsorship\View\Cell;

use Cake\View\Cell;
use Sponsorship\Service\SponsorShowcase;

/**
 * Logo sponsor di situs publik. Tidak menampilkan apa pun bila belum ada sponsor yang tayang (tidak ada blok kosong).
 * Tayangan dicatat agregat per hari, tanpa data pengunjung; bot diabaikan.
 */
class ShowcaseCell extends Cell
{
    public function display(string $mode = 'home', string $slug = ''): void
    {
        $svc = new SponsorShowcase();
        $groups = [];
        $flat = [];
        if ($mode === 'agenda') {
            $flat = $svc->forAgenda($slug);
            if ($flat !== []) {
                $groups['m'] = $flat;
            }
        } else {
            $groups = $svc->forHome();
            foreach ($groups as $list) {
                $flat = array_merge($flat, $list);
            }
        }
        $svc->recordImpressions($flat, $this->request->getHeaderLine('User-Agent'));
        $this->set(['groups' => $groups, 'mode' => $mode, 'count' => count($flat)]);
    }
}
