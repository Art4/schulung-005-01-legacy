<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use DispositionController;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use RehearsalCall;

#[Medium]
#[CoversClass(RehearsalCall::class)]
final class RehearsalCallTest extends TestCase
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

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-call-');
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
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Aufruf-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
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

    public function testEinsatzCreatesPersonSlot(): void
    {
        $id = (new RehearsalCall())->apply($this->db, [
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

    public function testCancelledRehearsalRejectsBestellung(): void
    {
        q($this->db, "UPDATE rehearsal SET status='X' WHERE id=1");

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Die Probe ist abgesagt.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '',
            'b' => '',
            'scene' => '',
        ]);
    }

    public function testControllerDelegateMatchesCall(): void
    {
        $id = $this->controller->aufrufAction([
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '',
            'b' => '',
            'scene' => 'via',
        ]);
        self::assertSame(1, $id);
        $slot = one($this->db, 'SELECT scene FROM slot WHERE rehearsal=? AND person=?', [1, 2]);
        self::assertSame('via', $slot['scene']);
    }

    public function testAufnahmeTogglesRecordedFlag(): void
    {
        q($this->db, 'INSERT INTO slot(id,rehearsal,scene,person,recorded) VALUES (10,1,?,?,0)', ['Szene', 2]);

        (new RehearsalCall())->apply($this->db, [
            'op' => 'aufnahme',
            'id' => '1',
            'slot' => '10',
        ]);

        $slot = one($this->db, 'SELECT recorded FROM slot WHERE id=?', [10]);
        self::assertSame(1, (int) $slot['recorded']);
    }

    public function testGruppenAusnahmeWritesExclusion(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Ensemble', 0]);
        q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2), (1,3)');
        q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (11,1,?,1,0)', ['Chor']);

        (new RehearsalCall())->apply($this->db, [
            'op' => 'gruppen_ausnahme',
            'id' => '1',
            'slot' => '11',
            'person' => '3',
        ]);

        $row = one($this->db, 'SELECT 1 AS ok FROM exclusion WHERE slot=? AND person=?', [11, 3]);
        self::assertNotNull($row);
    }

    public function testNachbestellenClearsExclusionWhenNotFrozen(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Ensemble', 0]);
        q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2), (1,3)');
        q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (12,1,?,1,0)', ['Chor']);
        q($this->db, 'INSERT INTO exclusion(slot,person) VALUES (12,3)');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'nachbestellen',
            'id' => '1',
            'slot' => '12',
            'person' => '3',
        ]);

        $row = one($this->db, 'SELECT 1 AS ok FROM exclusion WHERE slot=? AND person=?', [12, 3]);
        self::assertNull($row);
    }

    public function testBestellungOnPublishedDayFreezesConfirmedProbe(): void
    {
        q($this->db, "UPDATE rehearsal SET status='B' WHERE id=1");
        q($this->db, 'INSERT INTO publication VALUES (?)', ['2026-11-16']);
        q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2)');
        q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (13,1,?,1,0)', ['Chor']);

        (new RehearsalCall())->apply($this->db, [
            'op' => 'aufnahme',
            'id' => '1',
            'slot' => '13',
        ]);

        self::assertNotNull(one($this->db, 'SELECT 1 AS ok FROM frozen WHERE rehearsal=?', [1]));
        $called = q($this->db, 'SELECT person FROM called WHERE slot=?', [13])->fetchAll(PDO::FETCH_COLUMN);
        self::assertSame([2], array_map('intval', $called));
    }

    public function testBestellungWithoutPublicationDoesNotFreeze(): void
    {
        q($this->db, "UPDATE rehearsal SET status='B' WHERE id=1");
        q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2)');
        q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (14,1,?,1,0)', ['Chor']);

        (new RehearsalCall())->apply($this->db, [
            'op' => 'aufnahme',
            'id' => '1',
            'slot' => '14',
        ]);

        self::assertNull(one($this->db, 'SELECT 1 AS ok FROM frozen WHERE rehearsal=?', [1]));
    }
}
