<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use Theater\Http\DispositionController;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Rehearsal\RehearsalScheduler;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(RehearsalScheduler::class)]
final class RehearsalSchedulerTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    private DispositionController $controller;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-termin-');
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

        $this->controller = new DispositionController($this->db);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testBuchenCreatesConfirmedRehearsal(): void
    {
        $form = [
            'op' => 'buchen',
            'title' => 'Leseprobe',
            'day' => '2026-11-16',
            'start' => '10:00',
            'end' => '11:00',
            'room' => '1',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
        ];
        $id = (new RehearsalScheduler())->apply($this->db, $form);

        $this->assertSame(1, $id);
        $row = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [$id]);
        $this->assertNotNull($row);
        $this->assertSame('B', $row['status']);
        $this->assertSame('Leseprobe', $row['title']);
        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [$id]);
        $this->assertSame('Probe angesetzt und bestätigt', $note['note']);
    }

    public function testSpeichernNotesTerminChangeWhenDayOrRoomMoves(): void
    {
        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (2,?,?,?,?,?)', [
            'Probe 2', 1, 0, 1, 0,
        ]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Alt', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        (new RehearsalScheduler())->apply($this->db, [
            'op' => 'speichern',
            'id' => '1',
            'title' => 'Alt',
            'day' => '2026-11-17',
            'start' => '10:00',
            'end' => '11:00',
            'room' => '2',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
        ]);

        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        $this->assertStringStartsWith('Termin geändert:', $note['note']);
        $this->assertStringContainsString('Probe 1', (string) $note['note']);
        $this->assertStringContainsString('Probe 2', (string) $note['note']);
    }

    public function testWiederAnsetzenNotesJournal(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,previous_status,kind) VALUES (1,?,?,?,?,?,?,'X','V','L')",
            ['Wieder', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        (new RehearsalScheduler())->apply($this->db, [
            'op' => 'wieder',
            'id' => '1',
            'title' => 'Wieder',
            'day' => '2026-11-16',
            'start' => '10:00',
            'end' => '11:00',
            'room' => '1',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
        ]);

        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        $this->assertSame('Probe wieder angesetzt', $note['note']);
    }

    public function testEmptyTitleIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Bitte Titel, Produktion, Raum und Probenart prüfen.');

        (new RehearsalScheduler())->apply($this->db, [
            'op' => 'speichern',
            'title' => '',
            'day' => '2026-11-16',
            'start' => '10:00',
            'end' => '11:00',
            'room' => '1',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
        ]);
    }

    public function testControllerDelegateMatchesScheduler(): void
    {
        $form = [
            'op' => 'buchen',
            'title' => 'Via Controller',
            'day' => '2026-11-16',
            'start' => '12:00',
            'end' => '13:00',
            'room' => '1',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
        ];
        $id = $this->controller->terminAction($form);
        $row = (new Db())->one($this->db, 'SELECT title,status FROM rehearsal WHERE id=?', [$id]);
        $this->assertSame('Via Controller', $row['title']);
        $this->assertSame('B', $row['status']);
    }

    public function testAbsagenCancelsConfirmedProbe(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Absage', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $id = (new RehearsalScheduler())->apply($this->db, [
            'op' => 'absagen',
            'id' => '1',
        ]);

        $this->assertSame(1, $id);
        $this->assertSame('X', (new Db())->one($this->db, 'SELECT status FROM rehearsal WHERE id=?', [1])['status']);
    }

    public function testAbsagenOnAlreadyCancelledIsNoOp(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,previous_status,kind) VALUES (1,?,?,?,?,?,?,'X','V','L')",
            ['Schon weg', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $id = (new RehearsalScheduler())->apply($this->db, [
            'op' => 'absagen',
            'id' => '1',
        ]);

        $this->assertSame(1, $id);
        $this->assertSame('X', (new Db())->one($this->db, 'SELECT status FROM rehearsal WHERE id=?', [1])['status']);
    }

    public function testSpeichernOnCancelledWithoutWiederIsRejected(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,previous_status,kind) VALUES (1,?,?,?,?,?,?,'X','V','L')",
            ['Gesperrt', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Diesen Vorgang zuerst in der Terminliste neu öffnen.');

        (new RehearsalScheduler())->apply($this->db, [
            'op' => 'speichern',
            'id' => '1',
            'title' => 'Gesperrt',
            'day' => '2026-11-16',
            'start' => '10:00',
            'end' => '11:00',
            'room' => '1',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
        ]);
    }

    public function testOverrideReleasesCollidingVormerkung(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Vormerk', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $id = (new RehearsalScheduler())->apply($this->db, [
            'op' => 'buchen',
            'title' => 'Vorrang',
            'day' => '2026-11-16',
            'start' => '10:30',
            'end' => '11:30',
            'room' => '1',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
            'override' => '1',
        ]);

        $this->assertSame(2, $id);
        $this->assertSame('X', (new Db())->one($this->db, 'SELECT status FROM rehearsal WHERE id=?', [1])['status']);
        $this->assertSame('B', (new Db())->one($this->db, 'SELECT status FROM rehearsal WHERE id=?', [2])['status']);
    }

    public function testSpeichernWithoutWindowChangeNotesDaten(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Alt', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        (new RehearsalScheduler())->apply($this->db, [
            'op' => 'speichern',
            'id' => '1',
            'title' => 'Neu',
            'day' => '2026-11-16',
            'start' => '10:00',
            'end' => '11:00',
            'room' => '1',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
        ]);

        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        $this->assertSame('Dispositionsdaten geändert', $note['note']);
        $this->assertSame('Neu', (new Db())->one($this->db, 'SELECT title FROM rehearsal WHERE id=?', [1])['title']);
    }

    public function testBuchenWithApprovedNotesDispositionsfreigabe(): void
    {
        $id = (new RehearsalScheduler())->apply($this->db, [
            'op' => 'buchen',
            'title' => 'Freigabe',
            'day' => '2026-11-16',
            'start' => '10:00',
            'end' => '11:00',
            'room' => '1',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
            'approved' => '1',
        ]);

        $notes = (new Db())->q($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id', [$id])->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('Dispositionsfreigabe erteilt', $notes);
    }

    public function testSpeichernConfirmsVormerkungNotesBestaetigt(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Wird B', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        (new RehearsalScheduler())->apply($this->db, [
            'op' => 'buchen',
            'id' => '1',
            'title' => 'Wird B',
            'day' => '2026-11-16',
            'start' => '10:00',
            'end' => '11:00',
            'room' => '1',
            'production' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
        ]);

        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        $this->assertSame('Probe bestätigt', $note['note']);
        $this->assertSame('B', (new Db())->one($this->db, 'SELECT status FROM rehearsal WHERE id=?', [1])['status']);
    }
}

