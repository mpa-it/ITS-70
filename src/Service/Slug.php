<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Table;

/** Slug URL dari judul (huruf kecil, a-z0-9-), unik di tabel dengan akhiran -2, -3, … */
final class Slug
{
    public static function make(string $title): string
    {
        $t = mb_strtolower(trim($title));
        $t = strtr(
            $t,
            [
                'á' => 'a',
                'à' => 'a',
                'â' => 'a',
                'ä' => 'a',
                'é' => 'e',
                'è' => 'e',
                'ê' => 'e',
                'ë' => 'e',
                'í' => 'i',
                'ï' => 'i',
                'ó' => 'o',
                'ö' => 'o',
                'ú' => 'u',
                'ü' => 'u',
                '&' => ' dan ',
            ],
        );
        $t = (string)preg_replace('/[^a-z0-9]+/', '-', $t);
        $t = trim(substr($t, 0, 90), '-');

        return $t !== '' ? $t : 'tulisan';
    }

    public static function unique(Table $table, string $base, ?int $exceptId = null): string
    {
        $slug = $base;
        for ($i = 2; $i < 500; $i++) {
            $q = $table->find()->where(['slug' => $slug]);
            if ($exceptId !== null) {
                $q->where(['id !=' => $exceptId]);
            }
            if ($q->count() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i;
        }

        return $base . '-' . bin2hex(random_bytes(3));
    }
}
