<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Http\DispositionController;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(DispositionController::class)]
final class DispositionControllerTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    private DispositionController $controller;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-dispo-ctl-');
        $this->assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        $this->assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 1, 0,
        ]);
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        (new Db())->q(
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

        $this->assertStringContainsString('Disposition', $html);
        $this->assertStringContainsString('Ctl-Probe', $html);
        $this->assertStringContainsString('Hinweis', $html);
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

        $this->assertSame(2, $id);
        $row = (new Db())->one($this->db, 'SELECT title FROM rehearsal WHERE id=?', [2]);
        $this->assertSame('Neue', $row['title']);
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

        $this->assertSame(1, $id);
        $slot = (new Db())->one($this->db, 'SELECT * FROM slot WHERE rehearsal=? AND person=?', [1, 2]);
        $this->assertNotNull($slot);
        $this->assertSame('1', $slot['scene']);
    }

    public function testTagActionAushangPublishesDay(): void
    {
        $id = $this->controller->tagAction([
            'op' => 'aushang',
            'day' => '2026-11-16',
        ]);

        $this->assertSame(0, $id);
        $pub = (new Db())->one($this->db, 'SELECT day FROM publication WHERE day=?', ['2026-11-16']);
        $this->assertSame('2026-11-16', $pub['day']);
    }
}
