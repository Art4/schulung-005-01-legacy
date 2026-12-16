<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use DispositionController;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use RehearsalScheduler;

#[Medium]
#[CoversClass(RehearsalScheduler::class)]
final class RehearsalSchedulerTest extends TestCase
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
        require_once dirname(__DIR__, 3) . '/src/DispositionList.php';
        require_once dirname(__DIR__, 3) . '/src/mvc.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-termin-');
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

        self::assertSame(1, $id);
        $row = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [$id]);
        self::assertNotNull($row);
        self::assertSame('B', $row['status']);
        self::assertSame('Leseprobe', $row['title']);
        $note = one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [$id]);
        self::assertSame('Probe angesetzt und bestätigt', $note['note']);
    }

    public function testSpeichernNotesTerminChangeWhenDayOrRoomMoves(): void
    {
        q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (2,?,?,?,?,?)', [
            'Probe 2', 1, 0, 1, 0,
        ]);
        q(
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

        $note = one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        self::assertStringStartsWith('Termin geändert:', $note['note']);
        self::assertStringContainsString('Probe 1', $note['note']);
        self::assertStringContainsString('Probe 2', $note['note']);
    }

    public function testWiederAnsetzenNotesJournal(): void
    {
        q(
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

        $note = one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        self::assertSame('Probe wieder angesetzt', $note['note']);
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
        $row = one($this->db, 'SELECT title,status FROM rehearsal WHERE id=?', [$id]);
        self::assertSame('Via Controller', $row['title']);
        self::assertSame('B', $row['status']);
    }
}

