<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorAwareTrait;
use Exception;

/** Kunci pekerjaan cron agar tidak jalan ganda (unique index pada name; kunci kedaluwarsa dapat diambil alih). */
final class JobLock
{
    use LocatorAwareTrait;

    public function acquire(string $name, string $owner, int $ttlSeconds = 300): bool
    {
        $t = $this->fetchTable('JobLocks');
        $now = Clock::now();
        // ambil alih kunci kedaluwarsa secara atomik
        $taken = $t->updateAll(['owner' => $owner, 'locked_until' => $now->addSeconds($ttlSeconds)], ['name' => $name, 'locked_until <' => $now]);
        if ($taken > 0) {
            return true;
        }
        $e = $t->newEmptyEntity();
        $t->patchEntity($e, ['name' => $name, 'owner' => $owner, 'locked_until' => $now->addSeconds($ttlSeconds)], ['accessibleFields' => ['*' => true]]);
        try {
            return (bool)$t->save($e);
        } catch (Exception $e) {
            if (!UniqueViolation::is($e)) {
                throw $e;
            }

            return false;
        }
    }

    public function release(string $name, string $owner): void
    {
        $this->fetchTable('JobLocks')->deleteAll(['name' => $name, 'owner' => $owner]);
    }
}
