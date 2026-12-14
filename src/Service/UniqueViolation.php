<?php
declare(strict_types=1);

namespace App\Service;

use PDOException;
use Throwable;

/** Mengenali pelanggaran unique index (MySQL 1062 / SQLSTATE 23000, SQLite 19) di rantai exception. */
final class UniqueViolation
{
    public static function is(Throwable $e): bool
    {
        for ($x = $e; $x !== null; $x = $x->getPrevious()) {
            if ($x instanceof PDOException && (string)$x->getCode() === '23000') {
                return true;
            }
        }

        return false;
    }
}
