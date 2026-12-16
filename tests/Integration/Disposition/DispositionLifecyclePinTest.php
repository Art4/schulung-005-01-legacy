<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use PDO;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Disposition\DispositionLifecycle;
use Theater\Disposition\DispositionKalender;
use Theater\Disposition\DispositionLookups;
use Theater\Persistence\Db;


/**
 * Pin for Absage / Freigabe and Kalender / Lookup helpers (tickets 42–43).
 * CoversNothing: characterization pin at the DispositionLifecycle / DispositionKalender+DispositionLookups seam.
 */
#[Medium]
#[CoversNothing]
final class DispositionLifecyclePinTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-life-');
        $this->assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        $this->assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 0, 0,
        ]);
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,language) VALUES (1,?,?,?,?,?,?,'B','L','')",
            ['Pin-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testFreigabeWritesJournalNote(): void
    {
        $r = (new DispositionLookups())->termin($this->db, 1);
        (new DispositionLifecycle())->freigabe($this->db, $r, 'Pin-Notiz');

        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=?', [1]);
        $this->assertNotNull($note);
        $this->assertSame('Pin-Notiz', $note['note']);
    }

    public function testRausSetsStatusXAndJournalsGrund(): void
    {
        $r = (new DispositionLookups())->termin($this->db, 1);
        (new DispositionLifecycle())->raus($this->db, $r, 'Probe abgesagt');

        $row = (new DispositionLookups())->termin($this->db, 1);
        $this->assertSame('X', $row['status']);
        $this->assertSame('B', $row['previous_status']);
        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        $this->assertSame('Probe abgesagt', $note['note']);
    }

    public function testKalenderKeepsValidDayAndFallsBack(): void
    {
        $this->assertSame('2026-11-16', (new DispositionKalender())->kalender('2026-11-16'));
        $this->assertSame('2026-11-16', (new DispositionKalender())->kalender('nonsense'));
    }

    public function testZeitraumRejectsEqualStartAndEnd(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Datum und Uhrzeiten prüfen. Beginn und Ende müssen verschieden sein.');
        (new DispositionKalender())->zeitraum('2026-11-16', '10:00', '10:00');
    }

    public function testTerminLoadsAndMissingThrows(): void
    {
        $row = (new DispositionLookups())->termin($this->db, 1);
        $this->assertSame('Pin-Probe', $row['title']);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Probe nicht gefunden.');
        (new DispositionLookups())->termin($this->db, 999);
    }

    public function testSpracheAndPersonNameLookups(): void
    {
        $r = (new DispositionLookups())->termin($this->db, 1);
        $this->assertSame('de', (new DispositionLookups())->sprache($this->db, $r));
        $this->assertSame('Akteur', (new DispositionLookups())->personName($this->db, 2));
        $room = (new DispositionLookups())->raum($this->db, 1);
        $this->assertSame('Probe 1', $room['name']);
    }
}
