<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorAwareTrait;

/** Pembatas laju sederhana berbasis DB (cocok shared hosting). Kunci disimpan ter-hash, bukan IP mentah. */
final class RateLimiter
{
    use LocatorAwareTrait;

    /** @return bool true bila masih diizinkan (hit dicatat); false bila batas terlampaui */
    public function allow(string $bucket, string $key, int $max, int $windowSeconds): bool
    {
        $t = $this->fetchTable('RateHits');
        $now = Clock::now();
        $t->deleteAll(['created <' => $now->subSeconds(max($windowSeconds, 86400))]);
        $hash = Hasher::identifier($bucket . '|' . $key);
        $count = $t->find()->where(['bucket' => $bucket, 'key_hash' => $hash, 'created >=' => $now->subSeconds($windowSeconds)])->count();
        if ($count >= $max) {
            return false;
        }
        $e = $t->newEmptyEntity();
        $t->patchEntity($e, ['bucket' => $bucket, 'key_hash' => $hash, 'created' => $now], ['accessibleFields' => ['*' => true]]);
        $t->saveOrFail($e);

        return true;
    }
}
