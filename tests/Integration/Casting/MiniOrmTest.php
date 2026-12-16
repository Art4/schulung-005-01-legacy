<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Casting;

use Theater\DispoFehler;
use MiniOrm;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Rolle;

#[Medium]
#[CoversClass(MiniOrm::class)]
#[UsesClass(Rolle::class)]
final class MiniOrmTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/CastRoleOrm.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-orm-');
        self::assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/src/schema.sql');
        self::assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Bond', 'de']);
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?), (3,?,?)', [
            'Akteur A', 0, 'Akteur B', 0,
        ]);
        q($this->db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Bond','B',NULL,NULL)");
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testRolleLoadsRowIntoObject(): void
    {
        $orm = new MiniOrm($this->db);
        $rolle = $orm->rolle(1);

        self::assertInstanceOf(Rolle::class, $rolle);
        self::assertSame(1, (int) $rolle->id);
        self::assertSame('Bond', $rolle->name);
        self::assertSame('B', $rolle->tag);
    }

    public function testRolleMissingThrows(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Rolle nicht gefunden.');

        (new MiniOrm($this->db))->rolle(99);
    }

    public function testSaveWritesActiveAndAlternate(): void
    {
        $orm = new MiniOrm($this->db);
        $rolle = $orm->rolle(1);
        $rolle->active = 2;
        $rolle->alternate = 3;
        $orm->save($rolle);

        $row = one($this->db, 'SELECT active,alternate FROM role WHERE id=?', [1]);
        self::assertSame(2, (int) $row['active']);
        self::assertSame(3, (int) $row['alternate']);
    }
}
