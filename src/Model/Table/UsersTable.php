<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Entity\User;
use App\Service\Clock;
use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Datasource\EntityInterface;
use Cake\Datasource\Exception\RecordNotFoundException;
use Cake\Event\EventInterface;
use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;
use RuntimeException;

class UsersTable extends Table
{
    public const MIN_PASSWORD = 12;

    public function initialize(array $config): void
    {
        parent::initialize($config);
        $this->setTable('users');
        $this->setPrimaryKey('id');
        $this->setEntityClass(User::class);
        $this->addBehavior('Timestamp');
    }

    public function validationDefault(Validator $validator): Validator
    {
        return $validator
            ->requirePresence('email', 'create')->notEmptyString('email')->email('email')->maxLength('email', 190)
            ->requirePresence('name', 'create')->notEmptyString('name')->maxLength('name', 120);
    }

    public function buildRules(RulesChecker $rules): RulesChecker
    {
        return $rules->add($rules->isUnique(['email'], 'E-mail sudah terdaftar.'), ['errorField' => 'email']);
    }

    /** Argon2id. Panjang minimum dipaksa di sini, bukan hanya di form. */
    public static function hashPassword(string $plain): string
    {
        if (mb_strlen($plain) < self::MIN_PASSWORD) {
            throw new RuntimeException('Kata sandi minimal ' . self::MIN_PASSWORD . ' karakter.');
        }

        return (new DefaultPasswordHasher(['hashType' => PASSWORD_ARGON2ID]))->hash($plain);
    }

    /** Penguncian optimis: simpan hanya jika version di DB masih sama; lalu naikkan. */

    /** @param \Cake\Event\EventInterface<\Cake\ORM\Table> $event */
    public function beforeSave(EventInterface $event, EntityInterface $entity): void
    {
        if ($entity->isNew()) {
            return;
        }
        $expected = $entity->getOriginal('version');
        $current = $this->find()->select(['version'])->where(['id' => $entity->get('id')])->disableHydration()->first();
        if ($current !== null && (int)$current['version'] !== (int)$expected) {
            $event->stopPropagation();
            throw new RecordNotFoundException('Data telah diubah pengguna lain; muat ulang.');
        }
        $entity->set('version', (int)$expected + 1);
    }

    /**
     * @param \Cake\ORM\Query\SelectQuery<\App\Model\Entity\User> $q
     * @return \Cake\ORM\Query\SelectQuery<\App\Model\Entity\User>
     */
    public function findActive(SelectQuery $q): SelectQuery
    {
        return $q->where(['Users.is_active' => true, 'Users.deleted IS' => null]);
    }

    public function findActiveByEmail(string $email): ?User
    {
        $u = $this->find('active')->where(['Users.email' => $email])->first();

        return $u instanceof User ? $u : null;
    }

    /** Pengguna belum dihapus-lunak, atau RecordNotFoundException (404). */
    public function getLive(int $id): User
    {
        $u = $this->find()->where(['Users.id' => $id, 'Users.deleted IS' => null])->first();
        if (!$u instanceof User) {
            throw new RecordNotFoundException('Tidak ditemukan.');
        }

        return $u;
    }

    public function softDelete(User $user): void
    {
        $user->set('deleted', Clock::now());
        $user->set('is_active', false);
        $this->saveOrFail($user);
    }
}
