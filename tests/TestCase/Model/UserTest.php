<?php
declare(strict_types=1);

namespace App\Test\TestCase\Model;

use App\Model\Table\UsersTable;
use App\Test\TestCase\AppTestCase;
use Cake\Datasource\Exception\RecordNotFoundException;
use RuntimeException;

class UserTest extends AppTestCase
{
    public function testMassAssignmentCannotSetSensitiveFields(): void
    {
        $t = $this->getTableLocator()->get('Users');
        $u = $t->newEntity([
            'email' => 'x@example.test', 'name' => 'X', 'role' => 'super_admin', 'is_active' => true,
            'password_hash' => 'x', 'totp_secret_enc' => 'x', 'version' => 99, 'deleted' => '2020-01-01',
        ]);
        $this->assertNull($u->get('role'));
        $this->assertNull($u->get('password_hash'));
        $this->assertNull($u->get('totp_secret_enc'));
        $this->assertNull($u->get('version'));
        $this->assertSame('x@example.test', $u->email);
    }

    public function testPasswordIsArgon2idAndMinLengthEnforced(): void
    {
        $u = $this->makeUser('admin');
        $this->assertStringStartsWith('$argon2id$', $u->password_hash);
        $this->assertArrayNotHasKey('password_hash', $u->toArray(), 'disembunyikan dari serialisasi');
        $this->expectException(RuntimeException::class);
        UsersTable::hashPassword('pendek');
    }

    public function testOptimisticLockRejectsStaleWrite(): void
    {
        $t = $this->getTableLocator()->get('Users');
        $u = $this->makeUser('medkom');
        $a = $t->get($u->id);
        $b = $t->get($u->id);
        $a->set('name', 'A');
        $t->saveOrFail($a);
        $this->assertSame(2, $a->version);
        $b->set('name', 'B');
        $this->expectException(RecordNotFoundException::class);
        $t->save($b);
    }

    public function testDuplicateEmailRejected(): void
    {
        $this->makeUser('admin', 'sama@example.test');
        $t = $this->getTableLocator()->get('Users');
        $e = $t->newEntity(['email' => 'sama@example.test', 'name' => 'Dup']);
        $this->assertFalse((bool)$t->save($e));
        $this->assertArrayHasKey('email', $e->getErrors());
    }
}
