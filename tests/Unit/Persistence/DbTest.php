<?php

declare(strict_types=1);

namespace Theater\Tests\Unit\Persistence;

use PDO;
use PDOStatement;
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

        $this->assertStringEndsWith('/var/theater.sqlite', $file);
        $this->assertSame(dirname(__DIR__, 3) . '/var/theater.sqlite', $file);
    }

    public function testTheaterFileUsesEnvWhenSet(): void
    {
        putenv('THEATER_DB=/tmp/custom-theater.sqlite');

        $this->assertSame('/tmp/custom-theater.sqlite', (new Db())->theaterFile());
    }

    public function testTheaterDbReturnsConfiguredSqlitePdo(): void
    {
        $path = sys_get_temp_dir() . '/theater-db-unit-' . uniqid('', true) . '.sqlite';
        // Seed the file path before theaterDb opens it — kills DSN path ConcatOperandRemoval
        // (a bare "sqlite:" DSN would not see this marker table).
        $seed = new PDO('sqlite:' . $path);
        $seed->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $seed->exec('CREATE TABLE marker (id INTEGER PRIMARY KEY)');
        $seed->exec('INSERT INTO marker(id) VALUES (7)');
        $seed = null;

        putenv('THEATER_DB=' . $path);
        try {
            $pdo = (new Db())->theaterDb();
            $this->assertInstanceOf(PDO::class, $pdo);
            $this->assertSame(PDO::ERRMODE_EXCEPTION, $pdo->getAttribute(PDO::ATTR_ERRMODE));
            $this->assertSame(PDO::FETCH_ASSOC, $pdo->getAttribute(PDO::ATTR_DEFAULT_FETCH_MODE));
            $foreignKeys = $pdo->query('PRAGMA foreign_keys');
            $this->assertInstanceOf(PDOStatement::class, $foreignKeys);
            $this->assertSame('1', (string) $foreignKeys->fetchColumn());
            $busyTimeout = $pdo->query('PRAGMA busy_timeout');
            $this->assertInstanceOf(PDOStatement::class, $busyTimeout);
            $this->assertSame('5000', (string) $busyTimeout->fetchColumn());
            $this->assertSame(['id' => 7], (new Db())->one($pdo, 'SELECT id FROM marker WHERE id=?', [7]));
            $pdo->exec('CREATE TABLE t (id INTEGER PRIMARY KEY)');
            (new Db())->q($pdo, 'INSERT INTO t(id) VALUES (?)', [1]);
            $this->assertSame(['id' => 1], (new Db())->one($pdo, 'SELECT id FROM t WHERE id=?', [1]));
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

        $this->assertNull((new Db())->one($pdo, 'SELECT id FROM t WHERE id=?', [99]));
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
        $this->assertSame(42, $result);
        $this->assertSame(['id' => 1], (new Db())->one($pdo, 'SELECT id FROM t WHERE id=?', [1]));

        $caught = null;
        try {
            (new Db())->schreibe($pdo, static function () use ($pdo): never {
                (new Db())->q($pdo, 'INSERT INTO t(id) VALUES (?)', [2]);
                throw new \RuntimeException('boom');
            });
        } catch (Throwable $e) {
            $caught = $e;
        }
        $this->assertInstanceOf(\RuntimeException::class, $caught);
        $this->assertSame('boom', $caught->getMessage());
        $this->assertNull((new Db())->one($pdo, 'SELECT id FROM t WHERE id=?', [2]));
    }
}
