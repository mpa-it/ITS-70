<?php
declare(strict_types=1);

namespace Sponsorship\Model\Entity;

use Cake\ORM\Entity;

/**
 * @property int $id
 * @property string $idem_token
 * @property string $name
 * @property string $company
 * @property string $email
 * @property string|null $phone
 * @property string|null $job_title
 * @property string|null $package_pref
 * @property string|null $message
 * @property bool $want_proposal
 * @property \Cake\I18n\DateTime $consent_at
 * @property string $consent_text_ver
 * @property string $ip_hash
 * @property string $status
 * @property string|null $admin_notes
 * @property int $version
 * @property \Cake\I18n\DateTime $created
 */
class SponsorLead extends Entity
{
    /** Alur tindak lanjut calon sponsor (kunci lama new/contacted/closed tetap sah). */
    public const STATUSES = [
        'new' => 'Baru', 'contacted' => 'Dihubungi', 'negotiation' => 'Negosiasi', 'deal' => 'Sepakat', 'paid' => 'Lunas', 'closed' => 'Ditutup',
    ];

    /**
     * Hanya kolom isian formulir yang boleh diisi massal; status/token/consent/ip diset eksplisit di kode.
     */
    protected array $_accessible = [
        '*' => false,
        'name' => true, 'company' => true, 'job_title' => true, 'email' => true, 'phone' => true, 'package_pref' => true, 'message' => true,
    ];
}
