<?php
declare(strict_types=1);

namespace Sponsorship\Service;

use App\Service\Clock;
use App\Service\Hasher;
use App\Service\UniqueViolation;
use Cake\ORM\Locator\LocatorAwareTrait;
use Exception;

/** Catat unduhan proposal: satu baris per (lead, jalur, hari, IP ter-HMAC) - refresh tidak menggandakan. */
final class DownloadLog
{
    use LocatorAwareTrait;

    public function record(?int $leadId, string $via, string $ip): void
    {
        $t = $this->fetchTable('Sponsorship.ProposalDownloads');
        $e = $t->newEmptyEntity();
        $t->patchEntity($e, [
            'lead_id' => $leadId, 'via' => $via, 'day' => Clock::now()->format('Y-m-d'),
            'ip_hash' => Hasher::ip($ip), 'created' => Clock::now(),
        ], ['accessibleFields' => ['*' => true]]);
        try {
            $t->save($e);
        } catch (Exception $ex) {
            if (!UniqueViolation::is($ex)) {
                throw $ex;
            }
        }
    }
}
