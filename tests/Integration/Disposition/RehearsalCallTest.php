<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use Theater\Http\DispositionController;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Rehearsal\RehearsalCall;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(RehearsalCall::class)]
final class RehearsalCallTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    private DispositionController $controller;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-call-');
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

        $this->assertSame(1, $id);
        $slot = (new Db())->one($this->db, 'SELECT * FROM slot WHERE rehearsal=? AND person=?', [1, 2]);
        $this->assertNotNull($slot);
        $this->assertSame('1', $slot['scene']);
    }

    public function testCancelledRehearsalRejectsBestellung(): void
    {
        (new Db())->q($this->db, "UPDATE rehearsal SET status='X' WHERE id=1");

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
        $this->assertSame(1, $id);
        $slot = (new Db())->one($this->db, 'SELECT scene FROM slot WHERE rehearsal=? AND person=?', [1, 2]);
        $this->assertSame('via', $slot['scene']);
    }

    public function testAufnahmeTogglesRecordedFlag(): void
    {
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,person,recorded) VALUES (10,1,?,?,0)', ['Szene', 2]);

        (new RehearsalCall())->apply($this->db, [
            'op' => 'aufnahme',
            'id' => '1',
            'slot' => '10',
        ]);

        $slot = (new Db())->one($this->db, 'SELECT recorded FROM slot WHERE id=?', [10]);
        $this->assertSame(1, (int) $slot['recorded']);
    }

    public function testGruppenAusnahmeWritesExclusion(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Ensemble', 0]);
        (new Db())->q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2), (1,3)');
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (11,1,?,1,0)', ['Chor']);

        (new RehearsalCall())->apply($this->db, [
            'op' => 'gruppen_ausnahme',
            'id' => '1',
            'slot' => '11',
            'person' => '3',
        ]);

        $row = (new Db())->one($this->db, 'SELECT 1 AS ok FROM exclusion WHERE slot=? AND person=?', [11, 3]);
        $this->assertNotNull($row);
    }

    public function testNachbestellenClearsExclusionWhenNotFrozen(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Ensemble', 0]);
        (new Db())->q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2), (1,3)');
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (12,1,?,1,0)', ['Chor']);
        (new Db())->q($this->db, 'INSERT INTO exclusion(slot,person) VALUES (12,3)');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'nachbestellen',
            'id' => '1',
            'slot' => '12',
            'person' => '3',
        ]);

        $row = (new Db())->one($this->db, 'SELECT 1 AS ok FROM exclusion WHERE slot=? AND person=?', [12, 3]);
        $this->assertNull($row);
    }

    public function testBestellungOnPublishedDayFreezesConfirmedProbe(): void
    {
        (new Db())->q($this->db, "UPDATE rehearsal SET status='B' WHERE id=1");
        (new Db())->q($this->db, 'INSERT INTO publication VALUES (?)', ['2026-11-16']);
        (new Db())->q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2)');
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (13,1,?,1,0)', ['Chor']);

        (new RehearsalCall())->apply($this->db, [
            'op' => 'aufnahme',
            'id' => '1',
            'slot' => '13',
        ]);

        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 AS ok FROM frozen WHERE rehearsal=?', [1]));
        $called = (new Db())->q($this->db, 'SELECT person FROM called WHERE slot=?', [13])->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame([2], array_map(intval(...), $called));
    }

    public function testBestellungWithoutPublicationDoesNotFreeze(): void
    {
        (new Db())->q($this->db, "UPDATE rehearsal SET status='B' WHERE id=1");
        (new Db())->q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2)');
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (14,1,?,1,0)', ['Chor']);

        (new RehearsalCall())->apply($this->db, [
            'op' => 'aufnahme',
            'id' => '1',
            'slot' => '14',
        ]);

        $this->assertNull((new Db())->one($this->db, 'SELECT 1 AS ok FROM frozen WHERE rehearsal=?', [1]));
    }

    public function testEinsatzWithoutSelectionIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '',
            'role' => '',
            'troupe' => '',
            'a' => '',
            'b' => '',
            'scene' => '',
        ]);
    }

    public function testEinsatzWithPersonAndRoleIsRejected(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '1',
            'troupe' => '',
            'a' => '',
            'b' => '',
            'scene' => '',
        ]);
    }

    public function testEinsatzRoleFromOtherProductionIsRejected(): void
    {
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (2,?,?)', ['Macbeth', 'de']);
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,2,'Macbeth','',2)");

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '',
            'role' => '1',
            'troupe' => '',
            'a' => '',
            'b' => '',
            'scene' => '',
        ]);
    }

    public function testEinsatzInvalidFensterIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => 'abc',
            'b' => '10',
            'scene' => '',
        ]);
    }

    public function testEinsatzEnsembleOnFrozenProbeIsRejected(): void
    {
        (new Db())->q($this->db, 'INSERT INTO frozen VALUES (1)');

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für bereits veröffentlichte Proben einzelne Personen nachbestellen.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '',
            'role' => '',
            'troupe' => '1',
            'a' => '',
            'b' => '',
            'scene' => '',
        ]);
    }

    public function testSlotAendernMissingSlotIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Bestellung nicht gefunden.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'aufnahme',
            'id' => '1',
            'slot' => '999',
        ]);
    }

    public function testGruppenAusnahmeWithoutPersonIsRejected(): void
    {
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (20,1,?,1,0)', ['Chor']);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Ensemble und Person wählen.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'gruppen_ausnahme',
            'id' => '1',
            'slot' => '20',
            'person' => '',
        ]);
    }

    public function testNachbestellenWritesCalledWhenFrozen(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Ensemble', 0]);
        (new Db())->q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2), (1,3)');
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (21,1,?,1,0)', ['Chor']);
        (new Db())->q($this->db, 'INSERT INTO publication VALUES (?)', ['2026-11-16']);
        (new Db())->q($this->db, "UPDATE rehearsal SET status='B' WHERE id=1");
        (new Db())->q($this->db, 'INSERT INTO frozen VALUES (1)');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'nachbestellen',
            'id' => '1',
            'slot' => '21',
            'person' => '3',
        ]);

        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 AS ok FROM called WHERE slot=? AND person=?', [21, 3]));
    }

    public function testApplyWritesJournalFreigabeNote(): void
    {
        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '',
            'b' => '',
            'scene' => '1',
        ]);

        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=?', [1]);
        $this->assertNotNull($note);
        $this->assertSame('Bestellung geändert', $note['note']);
    }

    public function testApplyRunsGuardAndRejectsRoomClash(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Belegt', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, "UPDATE rehearsal SET status='B' WHERE id=1");

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Belegt“.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '',
            'b' => '',
            'scene' => '1',
        ]);
    }

    public function testEinsatzTroupeFlagStoresOneNotTwo(): void
    {
        (new Db())->q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2)');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '',
            'role' => '',
            'troupe' => '1',
            'a' => '',
            'b' => '',
            'scene' => 'Chor',
        ]);

        $slot = (new Db())->one($this->db, 'SELECT troupe FROM slot WHERE rehearsal=? AND troupe IS NOT NULL', [1]);
        $this->assertNotNull($slot);
        $this->assertSame(1, (int) $slot['troupe']);
    }

    public function testEinsatzFensterExactUpperBoundIsAccepted(): void
    {
        (new Db())->q($this->db, 'UPDATE rehearsal SET order_fixed=0 WHERE id=1');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '0',
            'b' => '1439',
            'scene' => '1',
        ]);

        $slot = (new Db())->one($this->db, 'SELECT a,b FROM slot WHERE rehearsal=? AND person=?', [1, 2]);
        $this->assertNotNull($slot);
        $this->assertSame(0, (int) $slot['a']);
        $this->assertSame(1439, (int) $slot['b']);
    }

    public function testEinsatzFensterAboveUpperBoundIsRejected(): void
    {
        (new Db())->q($this->db, 'UPDATE rehearsal SET order_fixed=0 WHERE id=1');

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '0',
            'b' => '1440',
            'scene' => '1',
        ]);
    }

    public function testEinsatzFensterEqualBoundsAreRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '10',
            'b' => '10',
            'scene' => '1',
        ]);
    }

    public function testEinsatzFensterOnlyStartIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '10',
            'b' => '',
            'scene' => '1',
        ]);
    }

    public function testEinsatzTrimsSceneAndStoresCostumeRecordedFlags(): void
    {
        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '',
            'b' => '',
            'scene' => '  Szene  ',
            'costume' => '1',
            'recorded' => '1',
        ]);

        $slot = (new Db())->one($this->db, 'SELECT scene,costume,recorded FROM slot WHERE rehearsal=? AND person=?', [1, 2]);
        $this->assertNotNull($slot);
        $this->assertSame('Szene', $slot['scene']);
        $this->assertSame(1, (int) $slot['costume']);
        $this->assertSame(1, (int) $slot['recorded']);
    }

    public function testAufnahmeTogglesRecordedFlagBackToZero(): void
    {
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,person,recorded) VALUES (30,1,?,?,1)', ['Szene', 2]);

        (new RehearsalCall())->apply($this->db, [
            'op' => 'aufnahme',
            'id' => '1',
            'slot' => '30',
        ]);

        $slot = (new Db())->one($this->db, 'SELECT recorded FROM slot WHERE id=?', [30]);
        $this->assertSame(0, (int) $slot['recorded']);
    }

    public function testGruppenAusnahmeRemovesCalledRow(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Ensemble', 0]);
        (new Db())->q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2), (1,3)');
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (31,1,?,1,0)', ['Chor']);
        (new Db())->q($this->db, 'INSERT INTO called(slot,person) VALUES (31,3)');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'gruppen_ausnahme',
            'id' => '1',
            'slot' => '31',
            'person' => '3',
        ]);

        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 AS ok FROM exclusion WHERE slot=? AND person=?', [31, 3]));
        $this->assertNull((new Db())->one($this->db, 'SELECT 1 AS ok FROM called WHERE slot=? AND person=?', [31, 3]));
    }

    public function testNachbestellenWhenFrozenKeepsExclusion(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Ensemble', 0]);
        (new Db())->q($this->db, 'INSERT INTO member(troupe,person) VALUES (1,2), (1,3)');
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe,recorded) VALUES (32,1,?,1,0)', ['Chor']);
        (new Db())->q($this->db, 'INSERT INTO exclusion(slot,person) VALUES (32,3)');
        (new Db())->q($this->db, 'INSERT INTO publication VALUES (?)', ['2026-11-16']);
        (new Db())->q($this->db, "UPDATE rehearsal SET status='B' WHERE id=1");
        (new Db())->q($this->db, 'INSERT INTO frozen VALUES (1)');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'nachbestellen',
            'id' => '1',
            'slot' => '32',
            'person' => '3',
        ]);

        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 AS ok FROM called WHERE slot=? AND person=?', [32, 3]));
        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 AS ok FROM exclusion WHERE slot=? AND person=?', [32, 3]));
    }

    public function testEinsatzWithPersonAndTroupeIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '1',
            'a' => '',
            'b' => '',
            'scene' => '',
        ]);
    }

    public function testEinsatzRoleInProductionCreatesSlot(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (5,1,'Hamlet','',2)");

        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '',
            'role' => '5',
            'troupe' => '',
            'a' => '',
            'b' => '',
            'scene' => 'Rolle',
        ]);

        $slot = (new Db())->one($this->db, 'SELECT role,person,troupe,a,b FROM slot WHERE rehearsal=? AND role=?', [1, 5]);
        $this->assertNotNull($slot);
        $this->assertSame(5, (int) $slot['role']);
        $this->assertNull($slot['person']);
        $this->assertNull($slot['troupe']);
        $this->assertNull($slot['a']);
        $this->assertNull($slot['b']);
    }

    public function testEinsatzFensterStoresIntegerOffsets(): void
    {
        (new RehearsalCall())->apply($this->db, [
            'op' => 'einsatz',
            'id' => '1',
            'person' => '2',
            'role' => '',
            'troupe' => '',
            'a' => '10',
            'b' => '40',
            'scene' => '',
        ]);

        $slot = (new Db())->one($this->db, 'SELECT a,b FROM slot WHERE rehearsal=? AND person=?', [1, 2]);
        $this->assertNotNull($slot);
        $this->assertSame(10, (int) $slot['a']);
        $this->assertSame(40, (int) $slot['b']);
        $this->assertNotSame('', $slot['a']);
        $this->assertNotSame('', $slot['b']);
    }
}
