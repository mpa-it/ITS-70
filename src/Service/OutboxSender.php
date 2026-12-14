<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Mailer\Mailer;
use Cake\ORM\Locator\LocatorAwareTrait;
use Throwable;

/**
 * Mengirim e-mail PENDING dengan kunci pekerjaan (tidak jalan ganda). Gagal -> coba lagi dengan jeda
 * bertambah, berhenti di MAX_ATTEMPTS (FAILED). Tanpa konfigurasi SMTP (EMAIL_TRANSPORT_DEFAULT_URL),
 * pesan hanya dicatat ke log dan ditandai LOGGED - tidak ada e-mail keluar dari lingkungan pengembangan.
 */
final class OutboxSender
{
    use LocatorAwareTrait;

    public const MAX_ATTEMPTS = 5;
    public const LOCK = 'outbox_send';

    /**
     * @var callable(string, string, string): void
     */
    private $deliver;

    /** @param (callable(string, string, string): void)|null $deliver (to, subject, body); null = pilih otomatis */
    public function __construct(?callable $deliver = null, private readonly bool $live = false)
    {
        $this->deliver = $deliver ?? static function (string $to, string $subject, string $body): void {
            $m = new Mailer('default');
            $m->setTo($to)->setSubject($subject)->deliver($body);
        };
    }

    public static function isConfigured(): bool
    {
        return (string)env('EMAIL_TRANSPORT_DEFAULT_URL', '') !== '' && (string)env('EMAIL_FROM', '') !== '';
    }

    /** @return array{sent:int, failed:int, logged:int} */
    public function run(int $batch = 20): array
    {
        $result = ['sent' => 0, 'failed' => 0, 'logged' => 0];
        $owner = bin2hex(random_bytes(8));
        $lock = new JobLock();
        if (!$lock->acquire(self::LOCK, $owner, 300)) {
            return $result;
        }
        try {
            $t = $this->fetchTable('EmailOutbox');
            $now = Clock::now();
            $rows = $t->find()->where(['status' => 'PENDING', 'next_attempt_at <=' => $now])->orderBy(['id' => 'ASC'])->limit($batch)->all();
            $send = $this->live || self::isConfigured();
            foreach ($rows as $row) {
                if (!$send) {
                    $row->set('status', 'LOGGED');
                    $t->saveOrFail($row);
                    $result['logged']++;
                    continue;
                }
                $attempts = (int)$row->get('attempts') + 1;
                $row->set('attempts', $attempts);
                try {
                    ($this->deliver)((string)$row->get('to_email'), (string)$row->get('subject'), (string)$row->get('body_text'));
                    $row->set('status', 'SENT');
                    $row->set('sent_at', Clock::now());
                    $row->set('last_error', null);
                    $result['sent']++;
                } catch (Throwable $e) {
                    $row->set('last_error', mb_substr($e::class, 0, 120));
                    if ($attempts >= self::MAX_ATTEMPTS) {
                        $row->set('status', 'FAILED');
                        $result['failed']++;
                    } else {
                        $row->set('next_attempt_at', Clock::now()->addMinutes(5 * $attempts * $attempts));
                    }
                }
                $t->saveOrFail($row);
            }
        } finally {
            $lock->release(self::LOCK, $owner);
        }

        return $result;
    }
}
