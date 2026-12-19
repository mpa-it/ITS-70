<?php
declare(strict_types=1);

namespace App\Controller\Admin;

use Agenda\Model\Entity\Agenda;
use App\Model\Entity\User;
use App\Service\Clock;
use App\Service\OutboxSender;
use Cake\Http\Response;
use Cake\I18n\Date;
use Konten\Model\Entity\ContentItem;
use Sponsorship\Service\ProposalStorage;

/**
 * Ringkasan: apa yang perlu dikerjakan hari ini, angka utama, sebaran konten per bulan, aktivitas terbaru.
 * Isi menyesuaikan peran (Medkom hanya melihat bagian konten).
 */
class DashboardController extends AppController
{
    public function index(): ?Response
    {
        $user = $this->currentUser();
        if ($user->role === User::ROLE_SCANNER) {
            return $this->redirect('/admin/bukber/pindai');
        }
        if ($user->role === User::ROLE_MEDKOM_ITS) {
            return $this->redirect('/admin/konten');
        }
        $mgr = in_array($user->role, ['super_admin', 'admin'], true);
        $sa = $user->role === 'super_admin';
        $today = new Date(Clock::now()->setTimezone('Asia/Jakarta')->format('Y-m-d'));
        $items = $this->fetchTable('Konten.ContentItems');
        $live = $items->find()->where(['deleted IS' => null, 'archived IS' => null]);
        $open = ['status NOT IN' => ['published', 'postponed']];

        $kpi = [
            'week' => (clone $live)->where(['scheduled_on >=' => $today, 'scheduled_on <=' => $today->addDays(6)])->count(),
            'overdue' => (clone $live)->where(['scheduled_on <' => $today] + $open)->count(),
            'published' => (clone $live)->where(['status' => 'published'])->count(),
            'total' => (clone $live)->count(),
        ];
        $todo = [];
        if ($kpi['overdue'] > 0) {
            $todo[] = [
                'alert',
                $kpi['overdue'] . ' konten lewat tanggal',
                'Belum terbit atau ditunda. Perbarui statusnya.',
                '/admin/konten?tampil=daftar&lewat=1',
            ];
        }
        $upcoming = (clone $live)->where([
            'scheduled_on >=' => $today,
            'scheduled_on <=' => $today->addDays(6),
        ])->orderBy(['scheduled_on' => 'ASC', 'id' => 'ASC'])->limit(8)->all()->toList();

        $nextAgenda = null;
        foreach ($this->fetchTable('Agenda.Agendas')->find('published')->all() as $a) {
            if ($a instanceof Agenda && !$a->starts_on->lessThan($today)) {
                $nextAgenda = $a;
                break;
            }
        }

        if ($mgr) {
            $kpi['leads'] = $this->fetchTable('Sponsorship.SponsorLeads')->find()->where(['status' => 'new', 'deleted IS' => null])->count();
            $kpi['leadsAll'] = $this->fetchTable('Sponsorship.SponsorLeads')->find()->where(['deleted IS' => null])->count();
            $outbox = $this->fetchTable('EmailOutbox');
            $kpi['failed'] = $outbox->find()->where(['status' => 'FAILED'])->count();
            $kpi['pending'] = $outbox->find()->where(['status' => 'PENDING'])->count();
            if ($kpi['leads'] > 0) {
                $todo[] = ['handshake', $kpi['leads'] . ' calon sponsor baru', 'Belum dihubungi. Tindak lanjuti dalam 1–2 hari kerja.', '/admin/sponsor'];
            }
            if ($kpi['failed'] > 0) {
                $todo[] = ['mail', $kpi['failed'] . ' email gagal terkirim', 'Periksa Outbox dan pengaturan SMTP.', '/admin/outbox'];
            }
            if (!OutboxSender::isConfigured()) {
                $todo[] = [
                    'info',
                    'SMTP belum diatur',
                    'Email masih tertahan di Outbox (' . $kpi['pending'] . ' menunggu). Isi pengaturan email di server.',
                    '/admin/outbox',
                ];
            }
            $noInfo = $this->fetchTable('Agenda.Agendas')->find('published')->where(['OR' => [
                'time_text IS' => null,
                'time_text' => '',
                'venue' => 'Diumumkan panitia',
            ]])->count();
            if ($noInfo > 0) {
                $todo[] = ['calendar', $noInfo . ' agenda belum lengkap', 'Waktu atau lokasi masih "diumumkan panitia".', '/admin/agenda'];
            }
            $noTitle = 0;
            foreach (
                $this->fetchTable('Panitia.CommitteeMembers')->find()->where([
                'published' => true,
                'deleted IS' => null,
                'angkatan IS NOT' => null,
                ])->all() as $m
            ) {
                if (method_exists($m, 'hasTitle') && !$m->hasTitle()) {
                    $noTitle++;
                }
            }
            if ($noTitle > 0) {
                $todo[] = ['users', $noTitle . ' nama panitia tanpa gelar', 'Lengkapi gelar bila ada, agar penulisan resmi tepat.', '/admin/panitia'];
            }
            if ($sa && !(new ProposalStorage())->exists()) {
                $todo[] = [
                    'file',
                    'Proposal sponsorship belum diunggah',
                    'Calon sponsor yang meminta proposal belum dapat menerima tautan.',
                    '/admin/proposal',
                ];
            }
        }

        // Sebaran konten per bulan: dari bulan konten pertama hingga terakhir (maks. 14 bulan)
        $chart = [];
        $range = (clone $live)->select(['mn' => $live->func()->min('scheduled_on'), 'mx' => $live->func()->max('scheduled_on')])->disableHydration()->first();
        if (is_array($range) && $range['mn'] !== null) {
            // Jendela 14 bulan di sekitar bulan berjalan (3 bulan ke belakang), dipotong ke rentang data
            $first = new Date(substr((string)$range['mn'], 0, 7) . '-01');
            $last = new Date(substr((string)$range['mx'], 0, 7) . '-01');
            $window = new Date($today->format('Y-m') . '-01');
            $window = $window->subMonths(3);
            $start = $first->greaterThan($window) ? $first : $window;
            $cap = $start->addMonths(13);
            $end = $last->lessThan($cap) ? $last : $cap;
            $m = $start;
            $n = 0;
            while (!$m->greaterThan($end) && $n < 14) {
                $q = (clone $live)->where(['scheduled_on >=' => $m, 'scheduled_on <' => $m->addMonths(1)]);
                $chart[] = [
                    'm' => $m, 'pub' => (clone $q)->where(['status' => 'published'])->count(),
                    'post' => (clone $q)->where(['status' => 'postponed'])->count(), 'all' => (clone $q)->count(),
                ];
                $m = $m->addMonths(1);
                $n++;
            }
        }

        $activity = [];
        if ($sa) {
            foreach ($this->fetchTable('AuditLogs')->find()->orderBy(['id' => 'DESC'])->limit(8)->all() as $l) {
                $activity[] = $l;
            }
        }

        $this->set(compact('user', 'mgr', 'sa', 'today', 'kpi', 'todo', 'upcoming', 'nextAgenda', 'chart', 'activity'));
        $this->set('statuses', ContentItem::STATUSES);

        return null;
    }
}
