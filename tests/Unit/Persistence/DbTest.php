<?php

declare(strict_types=1);

namespace Theater\Tests\Unit\Persistence;

use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;
use Throwable;

#[CoversClass(Db::class)]
final class DbTest extends TestCase
{
    protected function tearDown(): void
    {
        putenv('THEATER_DB');
        parent::tearDown();
    }

    public function testTheaterFileDefaultsToRepoVarSqlite(): void
    {
        putenv('THEATER_DB');
        $file = (new Db())->theaterFile();

        self::assertStringEndsWith('/var/theater.sqlite', $file);
        self::assertSame(dirname(__DIR__, 3) . '/var/theater.sqlite', $file);
    }

    public function testTheaterFileUsesEnvWhenSet(): void
    {
        putenv('THEATER_DB=/tmp/custom-theater.sqlite');

        self::assertSame('/tmp/custom-theater.sqlite', (new Db())->theaterFile());
    }

    public function testTheaterDbReturnsConfiguredSqlitePdo(): void
    {
        $path = sys_get_temp_dir() . '/theater-db-unit-' . uniqid('', true) . '.sqlite';
        putenv('THEATER_DB=' . $path);
        try {
            $pdo = (new Db())->theaterDb();
            self::assertInstanceOf(PDO::class, $pdo);
            self::assertSame(PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(PDO::ATTR_ERRMODE));
            self::assertSame(PDO::FETCH_ASSOC, $pdo->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE));
            $pdo->exec('CREATE TABLE t (id INTEGER PRIMARY KEY)');
            (new Db())->q($pdo, 'INSERT INTO t(id) VALUES (?)', [1]);
            self::assertSame(['id' => 1], (new Db())->one($pdo, 'SELECT id FROM t WHERE id=?', [1]));
        } finally {
            @unlink($path);
        }
    }

    public function testOneReturnsNullWhenNoRow(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('CREATE TABLE t (id INTEGER PRIMARY KEY)');

        self::assertNull((new Db())->one($pdo, 'SELECT id FROM t WHERE id=?', [99]));
    }

    public function testSchreibeCommitsAndRollsBack(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('CREATE TABLE t (id INTEGER PRIMARY KEY)');

        $result = (new Db())->schreibe($pdo, static function () use ($pdo): int {
            (new Db())->q($pdo, 'INSERT INTO t(id) VALUES (?)', [1]);

            return 42;
        });
        self::assertSame(42, $result);
        self::assertSame(['id' => 1], (new Db())->one($pdo, 'SELECT id FROM t WHERE id=?', [1]));

        $caught = null;
        try {
            (new Db())->schreibe($pdo, static function () use ($pdo): void {
                (new Db())->q($pdo, 'INSERT INTO t(id) VALUES (?)', [2]);
                throw new \RuntimeException('boom');
            });
        } catch (Throwable $e) {
            $caught = $e;
        }
        self::assertInstanceOf(\RuntimeException::class, $caught);
        self::assertSame('boom', $caught->getMessage());
        self::assertNull((new Db())->one($pdo, 'SELECT id FROM t WHERE id=?', [2]));
    }
}
