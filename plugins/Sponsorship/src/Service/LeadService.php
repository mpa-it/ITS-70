<?php
declare(strict_types=1);

namespace Sponsorship\Service;

use App\Service\Clock;
use App\Service\Hasher;
use App\Service\Outbox;
use App\Service\UniqueViolation;
use App\Site;
use Cake\Event\Event;
use Cake\Event\EventManager;
use Cake\ORM\Locator\LocatorAwareTrait;
use Cake\Routing\Router;
use Exception;
use LogicException;
use Sponsorship\Model\Entity\SponsorLead;

/**
 * Menyimpan minat sponsor secara idempoten: idem_token unik di DB -> kirim ulang formulir (refresh/klik ganda)
 * tidak menggandakan data maupun e-mail. E-mail hanya masuk outbox (dedupe_key per lead).
 */
final class LeadService
{
    use LocatorAwareTrait;

    public const CONSENT_VERSION = 'v1-2026-12';

    /**
     * @param array<string, mixed> $data
     * @return array{status:'created'|'duplicate'|'invalid', lead:\Sponsorship\Model\Entity\SponsorLead|null, errors:array<string, mixed>}
     */
    public function submit(array $data, string $idemToken, string $ip, bool $consent, bool $wantProposal): array
    {
        $t = $this->fetchTable('Sponsorship.SponsorLeads');
        $lead = $t->newEntity($data);
        if (!$lead instanceof SponsorLead) {
            throw new LogicException('Entitas SponsorLead tidak terdaftar.');
        }
        $errors = $lead->getErrors();
        if (!$consent) {
            $errors['consent'] = ['_empty' => 'Persetujuan pemrosesan data wajib dicentang.'];
        }
        if (!preg_match('/^[a-f0-9]{32}$/', $idemToken)) {
            $errors['idem'] = ['invalid' => 'Formulir kedaluwarsa, muat ulang halaman.'];
        }
        $pref = (string)($lead->package_pref ?? '');
        if ($pref !== '' && $this->fetchTable('Sponsorship.SponsorPackages')->find()->where(['slug' => $pref, 'published' => true])->count() === 0) {
            $errors['package_pref'] = ['invalid' => 'Paket tidak dikenal.'];
        }
        if ($errors !== []) {
            return ['status' => 'invalid', 'lead' => $lead, 'errors' => $errors];
        }
        $lead->set('package_pref', $pref === '' ? null : $pref);
        $lead->set('idem_token', $idemToken);
        $lead->set('want_proposal', $wantProposal);
        $lead->set('consent_at', Clock::now());
        $lead->set('consent_text_ver', self::CONSENT_VERSION);
        $lead->set('ip_hash', Hasher::ip($ip));
        $lead->set('status', 'new');
        try {
            $saved = $t->save($lead);
        } catch (Exception $e) {
            if (UniqueViolation::is($e)) {
                return ['status' => 'duplicate', 'lead' => null, 'errors' => []];
            }
            throw $e;
        }
        if (!$saved instanceof SponsorLead) {
            return ['status' => 'invalid', 'lead' => $lead, 'errors' => $lead->getErrors()];
        }
        $this->enqueueEmails($saved);
        EventManager::instance()->dispatch(new Event('Sponsorship.leadCreated', $this, ['lead' => $saved]));

        return ['status' => 'created', 'lead' => $saved, 'errors' => []];
    }

    private function enqueueEmails(SponsorLead $lead): void
    {
        $outbox = new Outbox();
        $link = '';
        if ($lead->want_proposal && (new ProposalStorage())->exists()) {
            $link = "\n\nProposal sponsorship (PDF), tautan berlaku " . ProposalLink::TTL_DAYS . " hari:\n"
                . Router::url('/sponsorship/proposal/' . ProposalLink::make($lead->id), true) . "\n";
        } elseif ($lead->want_proposal) {
            $link = "\n\nProposal akan kami kirimkan secara terpisah oleh panitia.\n";
        }
        $outbox->enqueue(
            'lead-ack:' . $lead->id,
            'lead_ack',
            $lead->email,
            'Terima kasih atas minat sponsorship 70th Teknik Sipil ITS',
            "Yth. {$lead->name},\n\nTerima kasih telah menyatakan minat sebagai sponsor rangkaian " . Site::NAME
            . ". Panitia akan menghubungi Anda melalui e-mail atau WhatsApp.{$link}\nSalam,\nPanitia 70th Teknik Sipil ITS\n",
        );
        $outbox->enqueue(
            'lead-notify:' . $lead->id,
            'lead_notify',
            Site::EMAIL,
            'Minat sponsorship baru: ' . $lead->company,
            "Minat sponsorship baru.\n\nNama: {$lead->name}\nPerusahaan: {$lead->company}\nJabatan: " . ($lead->job_title ?? '-')
                . "\nE-mail: {$lead->email}\nTelepon: "
            . ($lead->phone ?? '-') . "\nPaket: " . ($lead->package_pref ?? '-') . "\nMinta proposal: " . ($lead->want_proposal ? 'ya' : 'tidak')
            . "\n\nPesan:\n" . ($lead->message ?? '-') . "\n\nKelola di panel: /admin/sponsor/{$lead->id}\n",
        );
    }
}
