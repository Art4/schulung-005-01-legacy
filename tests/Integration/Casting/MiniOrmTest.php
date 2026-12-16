<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Casting;

use Theater\DispoFehler;
use Theater\Casting\MiniOrm;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Theater\Casting\Rolle;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(MiniOrm::class)]
#[UsesClass(Rolle::class)]
final class MiniOrmTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-orm-');
        $this->assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        $this->assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Bond', 'de']);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?), (3,?,?)', [
            'Akteur A', 0, 'Akteur B', 0,
        ]);
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Bond','B',NULL,NULL)");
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

        $this->assertInstanceOf(Rolle::class, $rolle);
        $this->assertSame(1, (int) $rolle->id);
        $this->assertSame('Bond', $rolle->name);
        $this->assertSame('B', $rolle->tag);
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

        $row = (new Db())->one($this->db, 'SELECT active,alternate FROM role WHERE id=?', [1]);
        $this->assertSame(2, (int) $row['active']);
        $this->assertSame(3, (int) $row['alternate']);
    }
}
