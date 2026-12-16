<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use BesetzungController;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Casting\MiniOrm;

#[Medium]
#[CoversClass(BesetzungController::class)]
final class BesetzungControllerTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    private BesetzungController $controller;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/view.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';
        require_once dirname(__DIR__, 3) . '/src/casting.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-bes-ctl-');
        self::assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/src/schema.sql');
        self::assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 1, 0,
        ]);
        q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        q($this->db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Hamlet','',2,NULL)");
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Bes-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);
        q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0)', ['de']);

        $_SESSION = ['token' => 'test-token'];
        $this->controller = new BesetzungController($this->db);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testConstructWiresMiniOrm(): void
    {
        self::assertInstanceOf(MiniOrm::class, $this->controller->orm);
        self::assertSame($this->db, $this->controller->d);
    }

    public function testIndexActionRendersBesetzungPage(): void
    {
        $html = $this->controller->indexAction('2026-11-16', 1, 'Meldung');

        self::assertStringContainsString('Besetzung', $html);
        self::assertStringContainsString('Bes-Probe', $html);
        self::assertStringContainsString('Meldung', $html);
    }

    public function testWechselActionAbdeckungSetsCover(): void
    {
        $id = $this->controller->wechselAction([
            'op' => 'abdeckung',
            'role' => '1',
            'id' => '1',
            'person' => '2',
            'day' => '2026-11-16',
        ]);

        self::assertSame(1, $id);
        $cover = one($this->db, 'SELECT person FROM cover WHERE rehearsal=? AND role=?', [1, 1]);
        self::assertSame(2, (int) $cover['person']);
    }
}
