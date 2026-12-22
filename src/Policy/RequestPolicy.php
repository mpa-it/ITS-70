<?php
declare(strict_types=1);

namespace App\Policy;

use App\Model\Entity\User;
use Authorization\IdentityInterface;
use Authorization\Policy\RequestPolicyInterface;
use Cake\Http\ServerRequest;

/**
 * RBAC DENY-BY-DEFAULT di tingkat rute. Setiap pasangan controller/action harus terdaftar di sini;
 * yang tidak terdaftar ditolak (404/403) tanpa terkecuali. Tes otomatis menelusuri seluruh rute
 * untuk memastikan tidak ada yang lolos tanpa aturan.
 */
final class RequestPolicy implements RequestPolicyInterface
{
    public const PUBLIC = 'public'; // tanpa login
    public const AUTH = 'auth'; // login sebagai staf inti (Super Admin, Admin, Medkom)
    public const KONTEN = 'konten'; // Kalender Konten: staf inti + Medkom ITS (dibatasi per PIC di pengontrol)
    public const ANY = 'any'; // login dengan peran apa pun, termasuk Petugas Check-in
    private const SA = User::ROLE_SUPER_ADMIN;
    private const AD = User::ROLE_ADMIN;
    private const PT = User::ROLE_SCANNER;

    /** @var array<string, array<string, string|list<string>>> */
    public const RULES = [
        'Pages' => ['display' => self::PUBLIC],
        'Legal' => ['privacy' => self::PUBLIC],
        'Seo' => ['robots' => self::PUBLIC, 'sitemap' => self::PUBLIC],
        'Health' => ['index' => self::PUBLIC],
        'Agendas' => ['index' => self::PUBLIC, 'view' => self::PUBLIC, 'ics' => self::PUBLIC],
        'Sponsorship' => ['index' => self::PUBLIC, 'thanks' => self::PUBLIC, 'proposal' => self::PUBLIC],
        'Admin/Leads' => ['index' => [self::SA, self::AD], 'view' => [self::SA, self::AD], 'status' => [self::SA, self::AD], 'export' => [self::SA, self::AD]],
        'Admin/Sponsors' => [
            'index' => [self::SA, self::AD],
            'add' => [self::SA, self::AD],
            'edit' => [self::SA, self::AD],
            'delete' => [self::SA, self::AD],
            'toggle' => [self::SA, self::AD],
        ],
        'Mitra' => ['go' => self::PUBLIC],
        'Admin/Proposal' => ['index' => [self::SA], 'upload' => [self::SA], 'download' => [self::SA]],
        'Admin/Outbox' => ['index' => [self::SA, self::AD], 'compose' => [self::SA, self::AD]],
        'Panitia' => ['index' => self::PUBLIC],
        'Admin/Members' => ['index' => [self::SA, self::AD], 'add' => [self::SA, self::AD], 'edit' => [self::SA, self::AD], 'delete' => [self::SA, self::AD]],
        'Logo' => ['index' => self::PUBLIC],
        'Admin/Content' => ['edit' => [self::SA, self::AD]],
        'Admin/Items' => [
            'index' => self::KONTEN, 'edit' => self::KONTEN, 'status' => self::KONTEN, 'export' => self::KONTEN,
            'add' => [self::SA, self::AD], 'master' => [self::SA, self::AD],
            'delete' => [self::SA, self::AD], 'archive' => [self::SA, self::AD], 'archived' => [self::SA, self::AD],
            'archiveBulk' => [self::SA, self::AD], 'restore' => [self::SA, self::AD], 'template' => [self::SA, self::AD],
            'backups' => [self::SA, self::AD], 'backupCreate' => [self::SA, self::AD], 'backupDownload' => [self::SA, self::AD],
            'backupRestore' => [self::SA, self::AD], 'backupRestoreApply' => [self::SA, self::AD],
            'import' => self::AUTH, 'importApply' => self::AUTH, 'sync' => self::AUTH, 'syncApply' => self::AUTH,
        ],
        'Admin/Agendas' => ['index' => [self::SA, self::AD], 'edit' => [self::SA, self::AD], 'delete' => [self::SA, self::AD]],
        'Admin/Auth' => ['login' => self::PUBLIC, 'logout' => self::ANY, 'google' => self::PUBLIC, 'googleCallback' => self::PUBLIC],
        'Admin/TwoFactor' => ['index' => self::ANY],
        'Berita' => ['index' => self::PUBLIC, 'view' => self::PUBLIC],
        'Galeri' => ['index' => self::PUBLIC, 'view' => self::PUBLIC],
        'Admin/News' => ['index' => self::AUTH, 'add' => self::AUTH, 'edit' => self::AUTH, 'delete' => [self::SA, self::AD]],
        'Admin/Gallery' => [
            'index' => self::AUTH,
            'add' => self::AUTH,
            'edit' => self::AUTH,
            'upload' => self::AUTH,
            'photo' => self::AUTH,
            'delete' => [self::SA, self::AD],
        ],
        'Admin/Account' => ['index' => self::ANY, 'codes' => self::ANY, 'regenerate' => self::ANY, 'unlinkGoogle' => self::ANY],
        'Admin/Dashboard' => ['index' => self::ANY],
        'Undangan' => ['view' => self::PUBLIC, 'rsvp' => self::PUBLIC, 'thanks' => self::PUBLIC],
        'Admin/Bukber' => [
            'index' => [self::SA, self::AD], 'view' => [self::SA, self::AD], 'add' => [self::SA, self::AD], 'edit' => [self::SA, self::AD],
            'decide' => [self::SA, self::AD], 'token' => [self::SA, self::AD], 'email' => [self::SA, self::AD], 'adjust' => [self::SA, self::AD],
            'delete' => [self::SA, self::AD], 'import' => [self::SA, self::AD], 'importApply' => [self::SA, self::AD],
            'export' => [self::SA, self::AD], 'history' => [self::SA, self::AD], 'stats' => [self::SA, self::AD, self::PT],
            'scan' => [self::SA, self::AD, self::PT], 'lookup' => [self::SA, self::AD, self::PT], 'checkin' => [self::SA, self::AD, self::PT],
            'search' => [self::SA, self::AD, self::PT],
        ],
        'Admin/Users' => [
            'index' => [self::SA],
            'add' => [self::SA],
            'edit' => [self::SA],
            'deactivate' => [self::SA],
            'activate' => [self::SA],
            'reset2fa' => [self::SA],
        ],
        'Admin/Settings' => ['index' => [self::SA, self::AD], 'toggle' => [self::SA, self::AD], 'values' => [self::SA]],
        'Admin/AuditLogs' => ['index' => [self::SA]],
        'Admin/System' => ['index' => [self::SA]],
    ];

    public function canAccess(?IdentityInterface $identity, ServerRequest $request): bool
    {
        $controller = (string)$request->getParam('controller');
        $prefix = (string)$request->getParam('prefix');
        $key = ($prefix !== '' ? $prefix . '/' : '') . $controller;
        $action = (string)$request->getParam('action');
        $rule = self::RULES[$key][$action] ?? null;

        return self::decide($rule, $identity);
    }

    /** @param list<string>|string|null $rule*/
    public static function decide(string|array|null $rule, ?IdentityInterface $identity): bool
    {
        if ($rule === null) {
            return false;
        }
        if ($rule === self::PUBLIC) {
            return true;
        }
        $user = $identity?->getOriginalData();
        if (!$user instanceof User || !$user->is_active) {
            return false;
        }
        if ($rule === self::AUTH) {
            return in_array($user->role, User::STAFF_ROLES, true);
        }
        if ($rule === self::KONTEN) {
            return in_array($user->role, User::KONTEN_ROLES, true);
        }
        if ($rule === self::ANY) {
            return in_array($user->role, User::ROLES, true);
        }

        return is_array($rule) && in_array($user->role, $rule, true);
    }
}
