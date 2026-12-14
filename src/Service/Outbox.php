<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorAwareTrait;
use Exception;

/**
 * Kotak keluar e-mail. Pengiriman TIDAK terjadi di permintaan web: aplikasi hanya mencatat (idempoten lewat
 * dedupe_key unik), lalu `bin/cake outbox_send` (cron) mengirim. E-mail tidak dapat ditarik kembali,
 * jadi tidak ada pengiriman massal otomatis dan setiap pesan hanya satu kali per dedupe_key.
 */
final class Outbox
{
    use LocatorAwareTrait;

    /** @return bool true bila pesan baru dicatat; false bila dedupe_key sudah ada (aman diulang) */
    public function enqueue(string $dedupeKey, string $kind, string $toEmail, string $subject, string $bodyText): bool
    {
        $subject = trim((string)preg_replace('/[\x00-\x1F\x7F]+/', ' ', $subject)); // anti injeksi header
        $t = $this->fetchTable('EmailOutbox');
        $e = $t->newEmptyEntity();
        $t->patchEntity($e, [
            'dedupe_key' => $dedupeKey, 'kind' => $kind, 'to_email' => $toEmail, 'subject' => $subject,
            'body_text' => $bodyText, 'status' => 'PENDING', 'attempts' => 0, 'next_attempt_at' => Clock::now(),
        ], ['accessibleFields' => ['*' => true]]);
        try {
            return (bool)$t->save($e);
        } catch (Exception $ex) {
            if (!UniqueViolation::is($ex)) {
                throw $ex;
            }

            return false;
        }
    }
}
