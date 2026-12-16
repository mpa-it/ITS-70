<?php
declare(strict_types=1);

namespace App\Model\Entity;

use Cake\ORM\Entity;

/**
 * Satu kejadian pemindaian/check-in (termasuk yang ditolak), tidak pernah diubah setelah dibuat.
 *
 * @property int $id
 * @property int|null $invitation_id
 * @property string $request_id
 * @property string $result
 * @property int $count
 * @property int|null $after_count
 * @property int|null $user_id
 * @property string|null $device
 * @property string $method
 * @property \Cake\I18n\DateTime $created
 */
class Checkin extends Entity
{
    public const RESULTS = [
        'ok' => 'Masuk', 'full' => 'Kuota sudah penuh', 'over' => 'Melebihi sisa kuota', 'revoked' => 'Undangan dicabut',
        'pending' => 'Belum disetujui', 'invalid' => 'QR tidak dikenal', 'undo' => 'Koreksi (dikurangi)',
    ];

    protected array $_accessible = ['*' => false];
}
