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

    public function testInvalidZeitraumIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Datum und Uhrzeiten prüfen. Beginn und Ende müssen verschieden sein.');

        (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'start' => '10:00',
            'end' => '10:00',
        ]));
    }

    public function testTitleIsTrimmedBeforePersist(): void
    {
        $id = (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'title' => "  Trimmed  \t",
        ]));

        $this->assertSame('Trimmed', (new Db())->one($this->db, 'SELECT title FROM rehearsal WHERE id=?', [$id])['title']);
    }

    public function testTitleOfExactly160CharactersIsAccepted(): void
    {
        $title = str_repeat('a', 160);
        $id = (new RehearsalScheduler())->apply($this->db, $this->baseForm(['title' => $title]));

        $this->assertSame($title, (new Db())->one($this->db, 'SELECT title FROM rehearsal WHERE id=?', [$id])['title']);
    }

    public function testTitleLongerThan160IsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Bitte Titel, Produktion, Raum und Probenart prüfen.');

        (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'title' => str_repeat('a', 161),
        ]));
    }

    public function testInvalidKindIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Bitte Titel, Produktion, Raum und Probenart prüfen.');

        (new RehearsalScheduler())->apply($this->db, $this->baseForm(['kind' => 'X']));
    }

    public function testInvalidLanguageIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Bitte Titel, Produktion, Raum und Probenart prüfen.');

        (new RehearsalScheduler())->apply($this->db, $this->baseForm(['language' => 'fr']));
    }

    public function testUnknownRoomIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Bitte Titel, Produktion, Raum und Probenart prüfen.');

        (new RehearsalScheduler())->apply($this->db, $this->baseForm(['room' => '99']));
    }

    public function testUnknownProductionIsRejected(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Bitte Titel, Produktion, Raum und Probenart prüfen.');

        (new RehearsalScheduler())->apply($this->db, $this->baseForm(['production' => '99']));
    }

    public function testSetupIsTrimmedAndFlagsStoredAsIntegers(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name) VALUES (1,?),(2,?)', ['Insp', 'Stunt']);

        $id = (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'kind' => 'R',
            'setup' => '  Aufbau  ',
            'fog' => '1',
            'order_fixed' => '1',
            'cues' => '1',
            'insp' => '1',
            'barefoot' => '1',
            'stunt' => '1',
            'full_run' => '1',
            'stunt_coord' => '2',
            'approved' => '1',
        ]));

        $row = (new Db())->one($this->db, 'SELECT setup,fog,order_fixed,cues,barefoot,stunt,full_run,approved,kind,insp,stunt_coord FROM rehearsal WHERE id=?', [$id]);
        $this->assertSame('Aufbau', $row['setup']);
        $this->assertSame(1, (int) $row['fog']);
        $this->assertSame(1, (int) $row['order_fixed']);
        $this->assertSame(1, (int) $row['cues']);
        $this->assertSame(1, (int) $row['insp']);
        $this->assertSame(1, (int) $row['barefoot']);
        $this->assertSame(1, (int) $row['stunt']);
        $this->assertSame(1, (int) $row['full_run']);
        $this->assertSame(2, (int) $row['stunt_coord']);
        $this->assertSame(1, (int) $row['approved']);
        $this->assertSame('R', $row['kind']);
    }

    public function testFullRunFlagIgnoredForLeseprobe(): void
    {
        $id = (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'kind' => 'L',
            'full_run' => '1',
        ]));

        $this->assertSame(0, (int) (new Db())->one($this->db, 'SELECT full_run FROM rehearsal WHERE id=?', [$id])['full_run']);
    }

    public function testFlagsAbsentStoreAsZero(): void
    {
        $id = (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'op' => 'speichern',
            'title' => 'Ohne Flags',
        ]));

        $row = (new Db())->one($this->db, 'SELECT fog,order_fixed,cues,barefoot,stunt,full_run,approved,status FROM rehearsal WHERE id=?', [$id]);
        $this->assertSame(0, (int) $row['fog']);
        $this->assertSame(0, (int) $row['order_fixed']);
        $this->assertSame(0, (int) $row['cues']);
        $this->assertSame(0, (int) $row['barefoot']);
        $this->assertSame(0, (int) $row['stunt']);
        $this->assertSame(0, (int) $row['full_run']);
        $this->assertSame(0, (int) $row['approved']);
        $this->assertSame('V', $row['status']);
        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [$id]);
        $this->assertSame('Probe vorgemerkt', $note['note']);
    }

    public function testWiederRestoresPreviousStatusOrDefaultsToV(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,previous_status,kind) VALUES (1,?,?,?,?,?,?,'X',NULL,'L')",
            ['NullPrev', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'op' => 'wieder',
            'id' => '1',
            'title' => 'NullPrev',
        ]));

        $this->assertSame('V', (new Db())->one($this->db, 'SELECT status FROM rehearsal WHERE id=?', [1])['status']);
    }

    public function testWiederRestoresPreviousStatusB(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,previous_status,kind) VALUES (1,?,?,?,?,?,?,'X','B','L')",
            ['War B', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'op' => 'wieder',
            'id' => '1',
            'title' => 'War B',
        ]));

        $this->assertSame('B', (new Db())->one($this->db, 'SELECT status FROM rehearsal WHERE id=?', [1])['status']);
    }

    public function testRoomOnlyChangeNotesTerminAenderung(): void
    {
        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (2,?,?,?,?,?)', [
            'Probe 2', 1, 0, 1, 0,
        ]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Nur Raum', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'op' => 'speichern',
            'id' => '1',
            'title' => 'Nur Raum',
            'room' => '2',
        ]));

        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        $this->assertSame(
            'Termin geändert: 2026-11-16 10:00–11:00 / Probe 1 → 2026-11-16 10:00–11:00 / Probe 2',
            $note['note'],
        );
    }

    public function testBuchenWithAushangFreezesEnsembleSlots(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (5,?,?)', ['Akteur', 0]);
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [5]);
        (new Db())->q($this->db, 'INSERT INTO publication VALUES (?)', ['2026-11-16']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Freeze via Scheduler', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, null, 1, null, null, 0, 0],
        );

        (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'op' => 'buchen',
            'id' => '1',
            'title' => 'Freeze via Scheduler',
        ]));

        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 AS ok FROM frozen WHERE rehearsal=?', [1]));
        $called = (new Db())->q($this->db, 'SELECT person FROM called WHERE slot=?', [1])->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame([5], array_map(intval(...), $called));
    }

    public function testWiederReleasesOpenGuestHold(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name) VALUES (1,?)', ['Gast']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,previous_status,kind) VALUES (1,?,?,?,?,?,?,'X','V','L')",
            ['Hold', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO guest_hold(rehearsal,person,a,b,release) VALUES (1,1,100,200,NULL)');

        (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'op' => 'wieder',
            'id' => '1',
            'title' => 'Hold',
        ]));

        $hold = (new Db())->one($this->db, 'SELECT release FROM guest_hold WHERE rehearsal=? AND person=?', [1, 1]);
        $this->assertSame('wieder angesetzt', $hold['release']);
    }

    public function testOverrideJournalNotesUseExactTitles(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Alte Vormerkung', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $id = (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'title' => 'Neue Buchung',
            'start' => '10:30',
            'end' => '11:30',
            'override' => '1',
        ]));

        $notesOld = (new Db())->q($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id', [1])->fetchAll(PDO::FETCH_COLUMN);
        $notesNew = (new Db())->q($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id', [$id])->fetchAll(PDO::FETCH_COLUMN);
        $this->assertContains('Vormerkung wegen „Neue Buchung“ freigegeben', $notesOld);
        $this->assertContains('Vorrang vor „Alte Vormerkung“ bestätigt', $notesNew);
    }

    public function testTerminChangeJournalUsesExactWindowAndRoomText(): void
    {
        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (2,?,?,?,?,?)', [
            'Probe 2', 1, 0, 1, 0,
        ]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Fenster', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'op' => 'speichern',
            'id' => '1',
            'title' => 'Fenster',
            'day' => '2026-11-17',
            'start' => '14:00',
            'end' => '15:30',
            'room' => '2',
        ]));

        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        $this->assertSame(
            'Termin geändert: 2026-11-16 10:00–11:00 / Probe 1 → 2026-11-17 14:00–15:30 / Probe 2',
            $note['note'],
        );
    }

    public function testApprovedOnlyJournalsWhenNewlySet(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,approved) VALUES (1,?,?,?,?,?,?,'V','L',1)",
            ['Schon frei', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        (new RehearsalScheduler())->apply($this->db, $this->baseForm([
            'op' => 'speichern',
            'id' => '1',
            'title' => 'Schon frei',
            'approved' => '1',
        ]));

        $notes = (new Db())->q($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id', [1])->fetchAll(PDO::FETCH_COLUMN);
        $this->assertNotContains('Dispositionsfreigabe erteilt', $notes);
        $this->assertContains('Dispositionsdaten geändert', $notes);
    }

    /**
     * @param array<string, mixed> $overrides
     *
     * @return array<string, mixed>
     */
    private function baseForm(array $overrides = []): array
    {
        return array_merge([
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
        ], $overrides);
    }
}

