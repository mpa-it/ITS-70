<?php
declare(strict_types=1);

namespace App\Model\Entity;

use ArrayAccess;
use Authentication\IdentityInterface as AuthIdentity;
use Authorization\AuthorizationServiceInterface;
use Authorization\IdentityInterface as AuthzIdentity;
use Authorization\Policy\ResultInterface;
use Cake\ORM\Entity;
use LogicException;

/**
 * Hanya field non-sensitif yang boleh di-mass-assign. password_hash, role, totp_*, is_active,
 * version, deleted TIDAK pernah dari input langsung: diset eksplisit oleh layanan/controller yang berhak.
 *
 * @property int $id
 * @property string $email
 * @property string $name
 * @property string $password_hash
 * @property string $role
 * @property string|null $totp_secret_enc
 * @property \Cake\I18n\DateTime|null $totp_confirmed_at
 * @property int|null $totp_last_step
 * @property bool $is_active
 * @property int $version
 * @property string|null $google_sub
 */
class User extends Entity implements AuthIdentity, AuthzIdentity
{
    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_MEDKOM = 'medkom';
    /** Medkom ITS: hanya Kalender Konten dan hanya konten yang PIC-nya tertaut ke akunnya. */
    public const ROLE_MEDKOM_ITS = 'medkom_its';
    /** Petugas check-in Civil Bukber: hanya halaman pemindai (tanpa data pribadi tamu selain nama & jumlah). */
    public const ROLE_SCANNER = 'petugas';
    public const ROLES = [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN, self::ROLE_MEDKOM, self::ROLE_MEDKOM_ITS, self::ROLE_SCANNER];
    /** Staf inti (panel penuh sesuai peran). Petugas sengaja tidak termasuk. */
    public const STAFF_ROLES = [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN, self::ROLE_MEDKOM];
    /** Peran yang boleh membuka Kalender Konten (Medkom ITS hanya melihat konten PIC-nya). */
    public const KONTEN_ROLES = [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN, self::ROLE_MEDKOM, self::ROLE_MEDKOM_ITS];
    /** Label tampilan peran. */
    public const ROLE_LABELS = [
        'super_admin' => 'Super Admin', 'admin' => 'Admin', 'medkom' => 'Medkom', 'medkom_its' => 'Medkom ITS', 'petugas' => 'Petugas Check-in',
    ];
    /** Peran yang wajib 2FA. */
    public const TWO_FACTOR_ROLES = [self::ROLE_SUPER_ADMIN, self::ROLE_ADMIN];

    protected array $_accessible = ['*' => false, 'name' => true, 'email' => true];
    protected array $_hidden = ['password_hash', 'totp_secret_enc', 'totp_last_step'];

    private ?AuthorizationServiceInterface $authorization = null;

    public function requiresTwoFactor(): bool
    {
        return in_array($this->role, self::TWO_FACTOR_ROLES, true);
    }

    public function hasTwoFactor(): bool
    {
        return $this->totp_confirmed_at !== null && $this->totp_secret_enc !== null;
    }

    /** @return array<mixed>|string|int|null */
    public function getIdentifier(): array|string|int|null
    {
        return $this->id;
    }

    /** @return \ArrayAccess<string, mixed>|array<string, mixed> */
    public function getOriginalData(): ArrayAccess|array
    {
        return $this;
    }

    public function can(string $action, mixed $resource): bool
    {
        return $this->authorization?->can($this, $action, $resource) ?? false;
    }

    public function canResult(string $action, mixed $resource): ResultInterface
    {
        return ($this->authorization ?? throw new LogicException('Authorization belum diset.'))->canResult($this, $action, $resource);
    }

    public function applyScope(string $action, mixed $resource, mixed ...$optionalArgs): mixed
    {
        return ($this->authorization ?? throw new LogicException('Authorization belum diset.'))->applyScope($this, $action, $resource, ...$optionalArgs);
    }

    public function setAuthorization(AuthorizationServiceInterface $service): static
    {
        $this->authorization = $service;

        return $this;
    }
}
