<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\AuditLabels;
use App\Service\AuditLogger;
use Cake\I18n\DateTime;

/** Audit log (Super Admin): hanya baca, dengan filter & paginasi. Rantai hash diperiksa setiap kali dibuka. */
class AuditLogsController extends AppController
{
    private const PER_PAGE = 50;

    public function index(): void
    {
        $t = $this->fetchTable('AuditLogs');
        $q = $t->find()->orderBy(['id' => 'DESC']);
        $aksi = (string)$this->request->getQuery('aksi', '');
        $groups = ['login' => 'Masuk & 2FA', 'konten' => 'Kalender Konten', 'sponsor' => 'Calon sponsor', 'etalase' => 'Etalase sponsor', 'email' => 'Email',
            'agenda' => 'Agenda', 'panitia' => 'Panitia', 'user' => 'Akun staf', 'proposal' => 'Proposal', 'flag' => 'Pengaturan'];
        if (isset($groups[$aksi])) {
            $prefixes = $aksi === 'login' ? ['login.%', '2fa.%', 'logout'] : ($aksi === 'flag' ? ['flag.%', 'setting.%'] : [$aksi . '.%']);
            $q->where(['OR' => array_map(static fn(string $p): array => ['action LIKE' => $p], $prefixes)]);
        } else {
            $aksi = '';
        }
        $pengguna = (int)$this->request->getQuery('pengguna', 0);
        if ($pengguna > 0) {
            $q->where(['user_id' => $pengguna]);
        }
        $dari = (string)$this->request->getQuery('dari', '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) {
            $q->where(['created >=' => new DateTime($dari . ' 00:00:00', 'Asia/Jakarta')]);
        } else {
            $dari = '';
        }
        $total = (clone $q)->count();
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min(max(1, (int)$this->request->getQuery('hal', 1)), $pages);
        $names = [];
        foreach ($this->users()->find()->select(['id', 'name'])->all() as $u) {
            $names[(int)$u->get('id')] = (string)$u->get('name');
        }
        $this->set([
            'logs' => $q->limit(self::PER_PAGE)->offset(($page - 1) * self::PER_PAGE)->all()->toList(),
            'brokenAt' => (new AuditLogger())->verifyChain(), 'groups' => $groups, 'names' => $names, 'labels' => AuditLabels::LABELS,
            'aksi' => $aksi, 'pengguna' => $pengguna, 'dari' => $dari, 'page' => $page, 'pages' => $pages, 'total' => $total,
        ]);
    }
}
