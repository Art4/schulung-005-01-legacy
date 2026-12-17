<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use Theater\Board\DayBoard;
use Theater\Http\DispositionController;
use Theater\Disposition\DispositionFreeze;
use Theater\Disposition\DispositionKalender;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;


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
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-day-');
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

        $this->assertSame(0, $id);
        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 FROM publication WHERE day=?', ['2026-11-16']));
        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 FROM published WHERE day=? AND rehearsal=?', ['2026-11-16', 1]));
    }

    public function testMitgliedAddsEnsembleMember(): void
    {
        $id = (new DayBoard())->apply($this->db, [
            'op' => 'mitglied',
            'day' => '2026-11-16',
            'person' => '2',
        ]);

        $this->assertSame(0, $id);
        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 FROM member WHERE troupe=1 AND person=?', [2]));
    }

    public function testControllerDelegateMatchesDayBoard(): void
    {
        $id = $this->controller->tagAction([
            'op' => 'aushang',
            'day' => '2026-11-16',
        ]);
        $this->assertSame(0, $id);
        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 FROM publication WHERE day=?', ['2026-11-16']));
    }

    public function testZusatzCollidesWithProbePersonSlot(): void
    {
        (new Db())->q(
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
        (new Db())->q(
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

        $this->assertSame(0, $id);
        $this->assertNotNull((new Db())->one(
            $this->db,
            'SELECT 1 FROM auxiliary WHERE person=? AND day=? AND start=?',
            [2, '2026-11-16', '12:00'],
        ));
    }

    public function testGastReleasesOpenHold(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Gast', 1]);
        (new Db())->q($this->db, 'INSERT INTO guest_hold(rehearsal,person,a,b,release) VALUES (1,3,0,100,NULL)');

        $id = (new DayBoard())->apply($this->db, [
            'op' => 'gast',
            'day' => '2026-11-16',
            'id' => '1',
            'person' => '3',
            'release' => 'anderweitig',
        ]);

        $this->assertSame(0, $id);
        $hold = (new Db())->one($this->db, 'SELECT release FROM guest_hold WHERE rehearsal=? AND person=?', [1, 3]);
        $this->assertSame('anderweitig zugesagt', $hold['release']);
        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        $this->assertSame('Gastfreigabe: anderweitig zugesagt', $note['note']);
    }

    public function testGastAbsageEmpfangen(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (4,?,?)', ['Gast2', 1]);
        (new Db())->q($this->db, 'INSERT INTO guest_hold(rehearsal,person,a,b,release) VALUES (1,4,0,100,NULL)');

        (new DayBoard())->apply($this->db, [
            'op' => 'gast',
            'day' => '2026-11-16',
            'id' => '1',
            'person' => '4',
            'release' => 'absage',
        ]);

        $hold = (new Db())->one($this->db, 'SELECT release FROM guest_hold WHERE rehearsal=? AND person=?', [1, 4]);
        $this->assertSame('Absage empfangen', $hold['release']);
    }

    public function testZusatzWithoutPersonThrows(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Eine Person für die Bestellung wählen.');

        (new DayBoard())->apply($this->db, [
            'op' => 'zusatz',
            'day' => '2026-11-16',
            'person' => '',
            'start' => '12:00',
            'end' => '12:30',
            'kind' => 'Kostüm',
        ]);
    }

    public function testZusatzBlockedByOpenGastAbsage(): void
    {
        $fenster = (new DispositionKalender())->band(['day' => '2026-11-16', 'start' => '12:00', 'end' => '12:30']);
        (new Db())->q($this->db, 'INSERT INTO guest_hold(rehearsal,person,a,b,release) VALUES (1,2,?,?,NULL)', [
            $fenster[0],
            $fenster[1],
        ]);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Die Absage für diese Person ist noch offen.');

        (new DayBoard())->apply($this->db, [
            'op' => 'zusatz',
            'day' => '2026-11-16',
            'person' => '2',
            'start' => '12:00',
            'end' => '12:30',
            'kind' => 'Maske',
        ]);
    }

    public function testZusatzBlockedByExistingAuxiliary(): void
    {
        (new Db())->q($this->db, 'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (2,?,?,?,?)', [
            '2026-11-16', '12:00', '12:30', 'Maske',
        ]);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Es gibt bereits eine Zusatzbestellung.');

        (new DayBoard())->apply($this->db, [
            'op' => 'zusatz',
            'day' => '2026-11-16',
            'person' => '2',
            'start' => '12:00',
            'end' => '12:30',
            'kind' => 'Maske',
        ]);
    }

    public function testMitgliedWithoutPersonThrows(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Eine Person für das Ensemble wählen.');

        (new DayBoard())->apply($this->db, [
            'op' => 'mitglied',
            'day' => '2026-11-16',
            'person' => '',
        ]);
    }

    public function testMitgliedRePrueftTroupeSlots(): void
    {
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,troupe,recorded) VALUES (1,?,1,0)', ['1']);

        $id = (new DayBoard())->apply($this->db, [
            'op' => 'mitglied',
            'day' => '2026-11-16',
            'person' => '2',
        ]);

        $this->assertSame(0, $id);
        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 FROM member WHERE troupe=1 AND person=?', [2]));
    }

    public function testAushangAlreadyPublishedThrows(): void
    {
        (new Db())->q($this->db, 'INSERT INTO publication VALUES (?)', ['2026-11-16']);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für diesen Tag hängt bereits ein Plan aus.');

        (new DayBoard())->apply($this->db, [
            'op' => 'aushang',
            'day' => '2026-11-16',
        ]);
    }

    public function testZusatzEqualStartEndThrows(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Datum und Uhrzeiten prüfen. Beginn und Ende müssen verschieden sein.');

        (new DayBoard())->apply($this->db, [
            'op' => 'zusatz',
            'day' => '2026-11-16',
            'person' => '2',
            'start' => '12:00',
            'end' => '12:00',
            'kind' => 'Maske',
        ]);
    }

    public function testZusatzStoresExactKindLabels(): void
    {
        (new DayBoard())->apply($this->db, [
            'op' => 'zusatz',
            'day' => '2026-11-16',
            'person' => '2',
            'start' => '12:00',
            'end' => '12:30',
            'kind' => 'Maske',
        ]);
        (new DayBoard())->apply($this->db, [
            'op' => 'zusatz',
            'day' => '2026-11-16',
            'person' => '2',
            'start' => '13:00',
            'end' => '13:30',
            'kind' => 'Kostüm',
        ]);

        $maske = (new Db())->one(
            $this->db,
            'SELECT kind FROM auxiliary WHERE person=? AND day=? AND start=?',
            [2, '2026-11-16', '12:00'],
        );
        $kostuem = (new Db())->one(
            $this->db,
            'SELECT kind FROM auxiliary WHERE person=? AND day=? AND start=?',
            [2, '2026-11-16', '13:00'],
        );
        $this->assertSame('Maske', $maske['kind']);
        $this->assertSame('Kostümanprobe', $kostuem['kind']);
    }

    public function testMitgliedWithCuesWithoutInspThrows(): void
    {
        (new Db())->q($this->db, 'UPDATE rehearsal SET cues=1,insp=NULL WHERE id=1');
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,troupe,recorded) VALUES (1,?,1,0)', ['1']);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für die technischen Zeichen fehlt die Inspizienz.');

        (new DayBoard())->apply($this->db, [
            'op' => 'mitglied',
            'day' => '2026-11-16',
            'person' => '2',
        ]);
    }

    public function testAushangWritesJournalAndFreezesConfirmedProbe(): void
    {
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,troupe,recorded) VALUES (1,?,1,0)', ['1']);
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);

        (new DayBoard())->apply($this->db, [
            'op' => 'aushang',
            'day' => '2026-11-16',
        ]);

        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 FROM frozen WHERE rehearsal=?', [1]));
        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        $this->assertSame('Im Tagesplan veröffentlicht', $note['note']);
    }
}
