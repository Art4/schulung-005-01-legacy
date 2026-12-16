<?php

declare(strict_types=1);

namespace Theater\Persistence;

use PDO;
use PDOStatement;
use Throwable;

/**
 * SQLite access helpers formerly procedural in src/bootstrap/db.php.
 *
 * @SuppressWarnings("PHPMD.ShortMethodName")
 */
final class Db
{
    public static function theaterFile(): string
    {
        $file = getenv('THEATER_DB');

        return $file === false || $file === '' ? dirname(__DIR__, 3) . '/var/theater.sqlite' : $file;
    }

    public static function theaterDb(): PDO
    {
        $d = new PDO('sqlite:' . self::theaterFile());
        $d->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $d->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $d->exec('PRAGMA foreign_keys=ON');
        $d->exec('PRAGMA busy_timeout=5000');

        return $d;
    }

    /**
     * @param list<mixed> $a
     */
    public static function q(PDO $d, string $s, array $a = []): PDOStatement
    {
        $o = $d->prepare($s);
        $o->execute($a);

        return $o;
    }

    /**
     * @param list<mixed> $a
     *
     * @return array<string, mixed>|null
     */
    public static function one(PDO $d, string $s, array $a = []): ?array
    {
        $row = self::q($d, $s, $a)->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @template T
     *
     * @param callable(): T $f
     *
     * @return T
     */
    public static function schreibe(PDO $d, callable $f): mixed
    {
        $d->exec('BEGIN IMMEDIATE');
        try {
            $r = $f();
            $d->exec('COMMIT');

            return $r;
        } catch (Throwable $e) {
            $d->exec('ROLLBACK');
            throw $e;
        }
    }
}
