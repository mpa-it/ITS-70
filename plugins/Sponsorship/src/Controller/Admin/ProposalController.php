<?php
declare(strict_types=1);

namespace Sponsorship\Controller\Admin;

use App\Controller\Admin\AppController;
use App\Service\AuditLogger;
use Cake\Http\Exception\NotFoundException;
use Cake\Http\Response;
use RuntimeException;
use Sponsorship\Service\DownloadLog;
use Sponsorship\Service\ProposalStorage;

/** HANYA Super Admin (RequestPolicy). Unggah dan unduhan dicatat di audit log. */
class ProposalController extends AppController
{
    public function index(): void
    {
        $this->set('info', (new ProposalStorage())->info());
    }

    public function upload(): ?Response
    {
        $this->request->allowMethod(['post']);
        $file = $this->request->getUploadedFile('proposal');
        if ($file === null || $file->getError() !== UPLOAD_ERR_OK) {
            $this->Flash->error('Pilih berkas PDF terlebih dahulu.');

            return $this->redirect('/admin/proposal');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'prop');
        if ($tmp === false) {
            throw new RuntimeException('Tidak dapat membuat berkas sementara.');
        }
        try {
            $file->moveTo($tmp);
            (new ProposalStorage())->storeFromPath($tmp, (int)$file->getSize());
            $info = (new ProposalStorage())->info();
            (new AuditLogger())->log(
                'proposal.uploaded',
                $this->currentUser()->id,
                'Proposal',
                null,
                ['sha256' => $info['sha256'] ?? null, 'size' => $info['size'] ?? null],
                $this->request->clientIp(),
            );
            $this->Flash->success('Proposal tersimpan (di luar folder publik).');
        } catch (RuntimeException $e) {
            $this->Flash->error($e->getMessage());
        } finally {
            if (is_file($tmp)) {
                unlink($tmp);
            }
        }

        return $this->redirect('/admin/proposal');
    }

    public function download(): Response
    {
        $this->request->allowMethod(['post']);
        $storage = new ProposalStorage();
        if (!$storage->exists()) {
            throw new NotFoundException();
        }
        $ip = $this->request->clientIp();
        (new AuditLogger())->log('proposal.downloaded', $this->currentUser()->id, 'Proposal', null, [], $ip);
        (new DownloadLog())->record(null, 'admin', $ip);

        return $this->response
            ->withFile($storage->path(), ['download' => true, 'name' => 'Proposal-Sponsorship-70th-Teknik-Sipil-ITS.pdf'])
            ->withHeader('Cache-Control', 'private, no-store')
            ->withHeader('X-Robots-Tag', 'noindex, nofollow');
    }
}
