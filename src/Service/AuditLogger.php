<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\AuditLog;
use Cake\ORM\Locator\LocatorAwareTrait;
use DateTimeInterface;

/**
 * Log audit append-only dengan rantai hash (setiap baris memuat hash baris sebelumnya).
 * Tidak ada API ubah/hapus; AuditLogsTable menolak update/delete. verifyChain() mendeteksi
 * penyuntingan langsung di basis data. Tidak mencatat data pribadi mentah: IP di-HMAC.
 */
final class AuditLogger
{
    use LocatorAwareTrait;

    public const GENESIS = '0000000000000000000000000000000000000000000000000000000000000000';

    /** @param array<string, mixed> $context */
    public function log(
        string $action,
        ?int $userId = null,
        ?string $entity = null,
        string|int|null $entityId = null,
        array $context = [],
        ?string $ip = null,
    ): void {
        $table = $this->fetchTable('AuditLogs');
        $table->getConnection()->transactional(function () use ($table, $action, $userId, $entity, $entityId, $context, $ip): void {
            $last = $table->find()->orderByDesc('id')->first();
            $prev = $last instanceof AuditLog ? $last->row_hash : self::GENESIS;
            $created = Clock::now();
            $row = [
                'user_id' => $userId,
                'action' => $action,
                'entity' => $entity,
                'entity_id' => $entityId === null ? null : (string)$entityId,
                'context' => $context === [] ? null : json_encode($context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'ip_hash' => $ip === null ? null : Hasher::ip($ip),
                'prev_hash' => $prev,
                'created' => $created,
            ];
            $row['row_hash'] = self::rowHash($row);
            $entityObj = $table->newEmptyEntity();
            $table->patchEntity($entityObj, $row, ['accessibleFields' => ['*' => true]]);
            $table->saveOrFail($entityObj);
        });
    }

    /** @param array<string, mixed> $row */
    public static function rowHash(array $row): string
    {
        $created = $row['created'];
        $createdStr = $created instanceof DateTimeInterface ? $created->format('Y-m-d H:i:s') : (string)$created;

        return hash('sha256', implode('|', [
            $row['prev_hash'], $row['user_id'] ?? '', $row['action'], $row['entity'] ?? '',
            $row['entity_id'] ?? '', $row['context'] ?? '', $row['ip_hash'] ?? '', $createdStr,
        ]));
    }

    /** @return int|null ID baris pertama yang rantainya putus, atau null bila utuh. */
    public function verifyChain(): ?int
    {
        $prev = self::GENESIS;
        foreach ($this->fetchTable('AuditLogs')->find()->orderBy(['id' => 'ASC'])->all() as $r) {
            if (!$r instanceof AuditLog) {
                continue;
            }
            $expected = self::rowHash([
                'prev_hash' => $prev, 'user_id' => $r->user_id, 'action' => $r->action, 'entity' => $r->entity,
                'entity_id' => $r->entity_id, 'context' => $r->context, 'ip_hash' => $r->ip_hash, 'created' => $r->created,
            ]);
            if ($r->prev_hash !== $prev || $r->row_hash !== $expected) {
                return $r->id;
            }
            $prev = $r->row_hash;
        }

        return null;
    }
}
