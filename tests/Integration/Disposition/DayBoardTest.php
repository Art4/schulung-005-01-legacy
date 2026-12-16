<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use DayBoard;
use DispositionController;
use DispositionFreeze;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[Medium]
#[CoversClass(DayBoard::class)]
#[UsesClass(DispositionFreeze::class)]
final class DayBoardTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    private DispositionController $controller;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/view.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';
        require_once dirname(__DIR__, 3) . '/src/RehearsalGuard.php';
        require_once dirname(__DIR__, 3) . '/src/RehearsalScheduler.php';
        require_once dirname(__DIR__, 3) . '/src/RehearsalCall.php';
        require_once dirname(__DIR__, 3) . '/src/DayBoard.php';
        require_once dirname(__DIR__, 3) . '/src/DispositionList.php';
        require_once dirname(__DIR__, 3) . '/src/mvc.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-day-');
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
            ['Tagesplan-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $this->controller = new DispositionController($this->db);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testAushangPublishesConfirmedDay(): void
    {
        $id = (new DayBoard())->apply($this->db, [
            'op' => 'aushang',
            'day' => '2026-11-16',
        ]);

        self::assertSame(0, $id);
        self::assertNotNull(one($this->db, 'SELECT 1 FROM publication WHERE day=?', ['2026-11-16']));
        self::assertNotNull(one($this->db, 'SELECT 1 FROM published WHERE day=? AND rehearsal=?', ['2026-11-16', 1]));
    }

    public function testMitgliedAddsEnsembleMember(): void
    {
        $id = (new DayBoard())->apply($this->db, [
            'op' => 'mitglied',
            'day' => '2026-11-16',
            'person' => '2',
        ]);

        self::assertSame(0, $id);
        self::assertNotNull(one($this->db, 'SELECT 1 FROM member WHERE troupe=1 AND person=?', [2]));
    }

    public function testControllerDelegateMatchesDayBoard(): void
    {
        $id = $this->controller->tagAction([
            'op' => 'aushang',
            'day' => '2026-11-16',
        ]);
        self::assertSame(0, $id);
        self::assertNotNull(one($this->db, 'SELECT 1 FROM publication WHERE day=?', ['2026-11-16']));
    }

    public function testZusatzCollidesWithProbePersonSlot(): void
    {
        q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 2],
        );

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Zusatzbestellung kollidiert mit „Tagesplan-Probe“.');

        (new DayBoard())->apply($this->db, [
            'op' => 'zusatz',
            'day' => '2026-11-16',
            'person' => '2',
            'start' => '10:15',
            'end' => '10:45',
            'kind' => 'Maske',
        ]);
    }

    public function testZusatzOutsideProbeWindowSucceeds(): void
    {
        q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 2],
        );

        $id = (new DayBoard())->apply($this->db, [
            'op' => 'zusatz',
            'day' => '2026-11-16',
            'person' => '2',
            'start' => '12:00',
            'end' => '12:30',
            'kind' => 'Maske',
        ]);

        self::assertSame(0, $id);
        self::assertNotNull(one(
            $this->db,
            'SELECT 1 FROM auxiliary WHERE person=? AND day=? AND start=?',
            [2, '2026-11-16', '12:00'],
        ));
    }
}
