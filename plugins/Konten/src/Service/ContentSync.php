<?php
declare(strict_types=1);

namespace Konten\Service;

use App\Service\Clock;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\ORM\Locator\LocatorAwareTrait;
use Konten\Model\Entity\ContentItem;

/**
 * Sinkronkan Kalender Konten dengan berkas XLSX/CSV: rencana (pratinjau) lalu terapkan hanya yang dipilih.
 *
 * Aturan keselamatan:
 * - Pencocokan baris = tanggal + judul (tanpa membedakan huruf). Hanya kolom yang ADA di berkas yang dibandingkan.
 * - Pada tanggal yang sama, bila tepat satu baris berkas dan satu konten panel sama-sama tak berpasangan, keduanya
 *   dianggap konten yang sama dengan judul diubah ("Ubah judul"); selain itu baris berkas = tambah baru.
 * - Konten panel yang tidak ada di berkas HANYA menjadi kandidat sembunyikan (hapus-lunak), tidak pernah otomatis.
 * - Perubahan berisiko (mengosongkan isian, menurunkan status dari Terbit) tidak dicentang secara bawaan.
 * - Setiap tindakan membawa versi konten saat pratinjau; bila berubah sejak itu, dilewati sebagai konflik.
 */
final class ContentSync
{
    use LocatorAwareTrait;

    /** Field yang dibandingkan => label tampil. */
    public const LABELS = [
        'title' => 'Judul', 'topic' => 'Topik', 'pillar' => 'Pilar', 'sub_pillar' => 'Sub-pilar', 'channels' => 'Kanal',
        'format_detail' => 'Detail format', 'pics' => 'PIC', 'status' => 'Status', 'cta' => 'CTA', 'notes' => 'Catatan',
        'revision_notes' => 'Catatan revisi', 'link_draft' => 'Link draf', 'link_ref' => 'Link referensi',
        'link_published' => 'Link terbit', 'agenda_slug' => 'Agenda',
    ];

    /**
     * Susun rencana tanpa mengubah apa pun.
     *
     * @return array{
     *   adds: list<array<string, mixed>>, updates: list<array<string, mixed>>, deletes: list<array<string, mixed>>,
     *   same: int, blocked: list<string>, invalid: list<array{0:int,1:string}>, warnings: list<array{0:int,1:string}>,
     *   pillarsNew: list<string>, picsNew: list<string>, columns: list<string>
     * }
     */
    public function plan(string $path, string $ext): array
    {
        $parsed = (new ContentImporter())->parse($path, $ext, true);
        $columns = $parsed['columns'];
        $items = $this->fetchTable('Konten.ContentItems');
        $pillars = [];
        foreach ($this->fetchTable('Konten.ContentPillars')->find()->all() as $p) {
            $pillars[(int)$p->get('id')] = (string)$p->get('name');
        }
        $pics = [];
        foreach ($this->fetchTable('Konten.ContentPics')->find()->all() as $p) {
            $pics[(int)$p->get('id')] = (string)$p->get('name');
        }

        /** @var array<string, \Konten\Model\Entity\ContentItem> $liveByKey */
        $liveByKey = [];
        $extraLive = [];
        foreach ($items->find()->where(['deleted IS' => null, 'archived IS' => null])->orderBy(['id' => 'ASC'])->all() as $it) {
            if (!$it instanceof ContentItem) {
                continue;
            }
            $k = self::key($it->scheduled_on->format('Y-m-d'), (string)$it->title);
            if (isset($liveByKey[$k])) {
                $extraLive[] = $it;
            } else {
                $liveByKey[$k] = $it;
            }
        }
        /** @var array<string, array<string, mixed>> $fileByKey */
        $fileByKey = [];
        foreach ($parsed['records'] as $r) {
            $fileByKey[self::key((string)$r['scheduled_on'], (string)$r['title'])] = $r;
        }

        $out = [
            'adds' => [], 'updates' => [], 'deletes' => [], 'same' => 0, 'blocked' => [],
            'invalid' => $parsed['invalid'], 'warnings' => $parsed['warnings'],
            'pillarsNew' => $parsed['pillarsNew'], 'picsNew' => $parsed['picsNew'], 'columns' => $columns,
        ];
        $maps = ['pillars' => $pillars, 'pics' => $pics];
        $n = ['u' => 0, 'a' => 0, 'd' => 0];

        foreach ($fileByKey as $k => $rec) {
            if (!isset($liveByKey[$k])) {
                continue;
            }
            $item = $liveByKey[$k];
            $changes = $this->diff($item, $rec, $columns, $maps);
            if ($changes === []) {
                $out['same']++;
            } else {
                $out['updates'][] = $this->updateAction('u' . ++$n['u'], $item, $rec, $changes, false);
            }
        }

        $fileLeft = array_diff_key($fileByKey, $liveByKey);
        $liveLeft = array_merge(array_values(array_diff_key($liveByKey, $fileByKey)), $extraLive);
        $fileByDate = [];
        foreach ($fileLeft as $k => $rec) {
            $fileByDate[(string)$rec['scheduled_on']][] = $k;
        }
        $liveByDate = [];
        foreach ($liveLeft as $idx => $it) {
            $liveByDate[$it->scheduled_on->format('Y-m-d')][] = $idx;
        }
        $paired = [];
        foreach ($fileByDate as $date => $fileKeys) {
            $liveIdx = $liveByDate[$date] ?? [];
            if (count($fileKeys) !== 1 || count($liveIdx) !== 1) {
                continue;
            }
            $rec = $fileLeft[$fileKeys[0]];
            $item = $liveLeft[$liveIdx[0]];
            $clash = $items->find()->where(['import_key' => (string)$rec['import_key'], 'id !=' => $item->id])->count();
            if ($clash > 0) {
                continue;
            }
            $changes = $this->diff($item, $rec, $columns, $maps);
            if ($changes !== []) {
                $out['updates'][] = $this->updateAction('u' . ++$n['u'], $item, $rec, $changes, true);
            } else {
                $out['same']++;
            }
            $paired[$fileKeys[0]] = true;
            $paired['L' . $liveIdx[0]] = true;
        }
        foreach ($fileLeft as $k => $rec) {
            if (isset($paired[$k])) {
                continue;
            }
            if ($items->find()->where(['import_key' => (string)$rec['import_key']])->count() > 0) {
                $out['blocked'][] = (string)$rec['scheduled_on'] . ' · ' . (string)$rec['title'];

                continue;
            }
            $out['adds'][] = ['id' => 'a' . ++$n['a'], 'record' => $rec];
        }
        foreach ($liveLeft as $idx => $it) {
            if (isset($paired['L' . $idx])) {
                continue;
            }
            $out['deletes'][] = [
                'id' => 'd' . ++$n['d'], 'item_id' => (int)$it->id, 'version' => (int)$it->version,
                'date' => $it->scheduled_on->format('Y-m-d'), 'title' => (string)$it->title,
                'status' => (string)$it->status,
            ];
        }
        usort($out['updates'], static fn(array $a, array $b): int => [$a['date'], $a['title']] <=> [$b['date'], $b['title']]);
        usort($out['deletes'], static fn(array $a, array $b): int => [$a['date'], $a['title']] <=> [$b['date'], $b['title']]);

        return $out;
    }

    /**
     * Terapkan hanya tindakan yang dipilih (id dari rencana). Id tak dikenal diabaikan.
     *
     * @param array<string, mixed> $plan hasil plan()
     * @param list<string> $selected
     * @return array{added:int, updated:int, deleted:int, conflicts:list<string>, failed:list<string>, pillars:int, pics:int, events:list<array{0:string,1:int,2:array<string,mixed>}>}
     */
    public function apply(array $plan, array $selected): array
    {
        $want = array_flip($selected);
        $res = ['added' => 0, 'updated' => 0, 'deleted' => 0, 'conflicts' => [], 'failed' => [], 'pillars' => 0, 'pics' => 0, 'events' => []];

        $records = [];
        foreach ((array)($plan['adds'] ?? []) as $a) {
            if (is_array($a) && isset($want[(string)$a['id']]) && is_array($a['record'])) {
                $records[] = $a['record'];
            }
        }
        if ($records !== []) {
            $r = (new ContentImporter())->apply($records);
            $res['added'] = $r['created'];
            $res['pillars'] += $r['pillars'];
            $res['pics'] += $r['pics'];
        }

        $items = $this->fetchTable('Konten.ContentItems');
        $pillarsT = $this->fetchTable('Konten.ContentPillars');
        $picsT = $this->fetchTable('Konten.ContentPics');
        $items->getConnection()->transactional(function () use ($plan, $want, $items, $pillarsT, $picsT, &$res): void {
            $pillarId = [];
            foreach ($pillarsT->find()->all() as $p) {
                $pillarId[mb_strtolower((string)$p->get('name'))] = (int)$p->get('id');
            }
            $picId = [];
            foreach ($picsT->find()->all() as $p) {
                $picId[mb_strtolower((string)$p->get('name'))] = (int)$p->get('id');
            }
            foreach ((array)($plan['updates'] ?? []) as $u) {
                if (!is_array($u) || !isset($want[(string)$u['id']])) {
                    continue;
                }
                $label = (string)$u['date'] . ' · ' . (string)$u['title'];
                try {
                    $item = $items->get((int)$u['item_id']);
                    if ($item->get('deleted') !== null || $item->get('archived') !== null || (int)$item->get('version') !== (int)$u['version']) {
                        $res['conflicts'][] = $label;

                        continue;
                    }
                    $data = [];
                    foreach ((array)$u['patch'] as $field => $value) {
                        $field = (string)$field;
                        if ($field === 'pillar') {
                            $name = (string)$value;
                            $data['pillar_id'] = $name === '' ? null : $this->masterId($pillarsT, $pillarId, $name, 60, $res['pillars']);
                        } elseif ($field === 'pics') {
                            $ids = [];
                            foreach ((array)$value as $name) {
                                $ids[] = $this->masterId($picsT, $picId, (string)$name, 80, $res['pics']);
                            }
                            $data['pic_ids'] = $ids;
                        } else {
                            $data[$field] = $value;
                        }
                    }
                    $items->patchEntity($item, $data);
                    if (isset($u['import_key'])) {
                        $item->set('import_key', (string)$u['import_key']);
                    }
                    if ($items->save($item)) {
                        $res['updated']++;
                        $res['events'][] = ['konten.updated', (int)$u['item_id'], ['via' => 'sinkron', 'kolom' => array_keys((array)$u['patch'])]];
                    } else {
                        $res['failed'][] = $label;
                    }
                } catch (RecordNotFoundException) {
                    $res['conflicts'][] = $label;
                }
            }
            foreach ((array)($plan['deletes'] ?? []) as $d) {
                if (!is_array($d) || !isset($want[(string)$d['id']])) {
                    continue;
                }
                $label = (string)$d['date'] . ' · ' . (string)$d['title'];
                try {
                    $item = $items->get((int)$d['item_id']);
                    if ($item->get('deleted') !== null || $item->get('archived') !== null || (int)$item->get('version') !== (int)$d['version']) {
                        $res['conflicts'][] = $label;

                        continue;
                    }
                    $item->set('deleted', Clock::now());
                    $item->setAccess('deleted', true);
                    if ($items->save($item)) {
                        $res['deleted']++;
                        $res['events'][] = ['konten.deleted', (int)$d['item_id'], ['via' => 'sinkron']];
                    } else {
                        $res['failed'][] = $label;
                    }
                } catch (RecordNotFoundException) {
                    $res['conflicts'][] = $label;
                }
            }
        });

        return $res;
    }

    private static function key(string $date, string $title): string
    {
        return $date . '|' . mb_strtolower($title);
    }

    /**
     * @param array<string, mixed> $rec
     * @param list<string> $columns
     * @param array{pillars: array<int, string>, pics: array<int, string>} $maps
     * @return list<array{field:string,label:string,old:string,new:string,raw:mixed}>
     */
    private function diff(ContentItem $item, array $rec, array $columns, array $maps): array
    {
        $out = [];
        $add = static function (string $field, string $old, string $new, mixed $raw) use (&$out): void {
            $out[] = ['field' => $field, 'label' => self::LABELS[$field], 'old' => $old, 'new' => $new, 'raw' => $raw];
        };
        foreach (self::LABELS as $field => $_) {
            if (!in_array($field, $columns, true)) {
                continue;
            }
            switch ($field) {
                case 'title':
                    $old = (string)$item->title;
                    $new = (string)$rec['title'];
                    if ($old !== $new) {
                        $add($field, $old, $new, $new);
                    }
                    break;
                case 'status':
                    $old = (string)$item->status;
                    $new = (string)$rec['status'];
                    if ($old !== $new) {
                        $add($field, ContentItem::STATUSES[$old] ?? $old, ContentItem::STATUSES[$new] ?? $new, $new);
                    }
                    break;
                case 'channels':
                    $old = $item->channelList();
                    $new = array_values((array)$rec['channels']);
                    $a = $old;
                    $b = array_map('strval', $new);
                    sort($a);
                    sort($b);
                    if ($a !== $b) {
                        $add($field, implode(', ', $old), implode(', ', $b), $b);
                    }
                    break;
                case 'pillar':
                    $old = $item->pillar_id === null ? '' : ($maps['pillars'][(int)$item->pillar_id] ?? '');
                    $new = (string)$rec['pillar'];
                    if (mb_strtolower($old) !== mb_strtolower($new)) {
                        $add($field, $old, $new, $new);
                    }
                    break;
                case 'pics':
                    $oldNames = array_map(static fn(int $i): string => $maps['pics'][$i] ?? '#' . $i, $item->picIdList());
                    $newNames = array_map('strval', array_values((array)$rec['pics']));
                    $a = array_map('mb_strtolower', $oldNames);
                    $b = array_map('mb_strtolower', $newNames);
                    sort($a);
                    sort($b);
                    if ($a !== $b) {
                        $add($field, implode(', ', $oldNames), implode(', ', $newNames), $newNames);
                    }
                    break;
                default: // sisanya: field teks biasa (kosong = NULL)
                    $old = (string)($item->get($field) ?? '');
                    $new = (string)($rec[$field] ?? '');
                    if ($old !== $new) {
                        $add($field, $old, $new, $new === '' ? null : $new);
                    }
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $rec
     * @param list<array{field:string,label:string,old:string,new:string,raw:mixed}> $changes
     * @return array<string, mixed>
     */
    private function updateAction(string $id, ContentItem $item, array $rec, array $changes, bool $rename): array
    {
        $risky = false;
        $patch = [];
        foreach ($changes as $c) {
            $patch[$c['field']] = $c['raw'];
            if ($c['new'] === '' && $c['old'] !== '') {
                $risky = true;
            }
            if ($c['field'] === 'status' && (string)$item->status === 'published') {
                $risky = true;
            }
        }
        $action = [
            'id' => $id, 'item_id' => (int)$item->id, 'version' => (int)$item->version,
            'date' => $item->scheduled_on->format('Y-m-d'), 'title' => (string)$item->title,
            'rename' => $rename, 'risky' => $risky, 'changes' => $changes, 'patch' => $patch,
        ];
        if ($rename) {
            $action['import_key'] = (string)$rec['import_key'];
        }

        return $action;
    }

    /**
     * @param \Cake\ORM\Table $table
     * @param array<string, int> $known
     */
    private function masterId(mixed $table, array &$known, string $name, int $max, int &$created): int
    {
        $k = mb_strtolower($name);
        if (!isset($known[$k])) {
            $e = $table->newEntity(['name' => mb_substr($name, 0, $max), 'sort' => count($known) + 1]);
            $table->saveOrFail($e);
            $known[$k] = (int)$e->get('id');
            $created++;
        }

        return $known[$k];
    }
}
