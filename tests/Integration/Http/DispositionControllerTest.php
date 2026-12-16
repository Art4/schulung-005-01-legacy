<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use DispositionController;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\DispoFehler;

#[Medium]
#[CoversClass(DispositionController::class)]
final class DispositionControllerTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    private DispositionController $controller;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/view.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';
        require_once dirname(__DIR__, 3) . '/src/mvc.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-dispo-ctl-');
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
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Ctl-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $_SESSION = ['token' => 'test-token'];
        $this->controller = new DispositionController($this->db);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testListeActionRendersDispositionPage(): void
    {
        $html = $this->controller->listeAction('2026-11-16', 1, 'Hinweis');

        self::assertStringContainsString('Disposition', $html);
        self::assertStringContainsString('Ctl-Probe', $html);
        self::assertStringContainsString('Hinweis', $html);
    }

    public function testTerminActionBuchenCreatesRehearsal(): void
    {
        $id = $this->controller->terminAction([
            'op' => 'buchen',
            'title' => 'Neue',
            'day' => '2026-11-17',
            'start' => '14:00',
            'end' => '15:00',
            'room' => '1',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
        ]);

        self::assertSame(2, $id);
        $row = one($this->db, 'SELECT title FROM rehearsal WHERE id=?', [2]);
        self::assertSame('Neue', $row['title']);
    }

    public function testWahlReturnsRowId(): void
    {
        self::assertSame(1, $this->controller->wahl('room', '1'));
    }

    public function testWahlMissingThrows(): void
    {
        $this->expectException(DispoFehler::class);
        $this->controller->wahl('room', '99');
    }

    public function testAufrufActionEinsatzAddsSlot(): void
    {
        $id = $this->controller->aufrufAction([
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '',
            'b' => '',
            'scene' => '1',
        ]);

        self::assertSame(1, $id);
        $slot = one($this->db, 'SELECT * FROM slot WHERE rehearsal=? AND person=?', [1, 2]);
        self::assertNotNull($slot);
        self::assertSame('1', $slot['scene']);
    }

    public function testTagActionAushangPublishesDay(): void
    {
        $id = $this->controller->tagAction([
            'op' => 'aushang',
            'day' => '2026-11-16',
        ]);

        self::assertSame(0, $id);
        $pub = one($this->db, 'SELECT day FROM publication WHERE day=?', ['2026-11-16']);
        self::assertSame('2026-11-16', $pub['day']);
    }
}
