<?php
declare(strict_types=1);

namespace App\View\Helper;

use App\Service\Asset;
use Cake\View\Helper;

/**
 * Ikon dari sprite lokal /img/icons.svg (CSP 'self', tanpa pustaka luar). Selalu dekoratif (aria-hidden).
 *
 * @extends \Cake\View\Helper<\Cake\View\View>
 */
class IconHelper extends Helper
{
    public const AGENDA = ['sayembara-logo', 'launching', 'bukber', 'halalbihalal', 'golf', 'civilcare', 'civilrun', 'ricec', 'talkshow', 'reunion'];

    public function i(string $name, string $class = ''): string
    {
        $name = (string)preg_replace('/[^a-z0-9-]/', '', $name);
        $cls = trim('ico-svg ' . $class);

        return '<svg class="' . h($cls) . '" aria-hidden="true" focusable="false" width="24" height="24"><use href="'
            . h(Asset::url('/img/icons.svg')) . '#i-' . $name . '"></use></svg>';
    }

    /** Ikon khusus agenda berdasarkan slug; slug tak dikenal memakai ikon jembatan. */
    public function agenda(string $slug, string $class = ''): string
    {
        return $this->i('ag-' . (in_array($slug, self::AGENDA, true) ? $slug : 'default'), $class);
    }
}
