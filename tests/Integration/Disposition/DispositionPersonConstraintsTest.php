<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\Disposition\DispositionPersonConstraints;
use Theater\Disposition\DispositionKalender;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(DispositionPersonConstraints::class)]
final class DispositionPersonConstraintsTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-person-');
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
            ['Andere Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testOverlappingAuxiliaryFindsCollision(): void
    {
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '10:00', '10:30', 'Maske'],
        );
        // Overlaps aux start but ends before aux end — kills schnitt($from,$to,$b[1],$b[1]).
        $fenster = (new DispositionKalender())->band(['day' => '2026-11-16', 'start' => '10:00', 'end' => '10:15']);

        $row = (new DispositionPersonConstraints())->overlappingAuxiliary(
            $this->db,
            2,
            '2026-11-16',
            $fenster[0],
            $fenster[1],
        );

        $this->assertNotNull($row);
        $this->assertSame('Maske', $row['kind']);
    }

    public function testOverlappingAuxiliaryReturnsNullWhenNoCollision(): void
    {
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '08:00', '08:30', 'Maske'],
        );
        $fenster = (new DispositionKalender())->band(['day' => '2026-11-16', 'start' => '10:00', 'end' => '11:00']);

        $this->assertNull((new DispositionPersonConstraints())->overlappingAuxiliary(
            $this->db,
            2,
            '2026-11-16',
            $fenster[0],
            $fenster[1],
        ));
    }

    public function testHasOpenGastAbsageRespectsExceptRehearsal(): void
    {
        $fenster = (new DispositionKalender())->band(['day' => '2026-11-16', 'start' => '10:00', 'end' => '11:00']);
        (new Db())->q(
            $this->db,
            'INSERT INTO guest_hold(rehearsal,person,a,b) VALUES (?,?,?,?)',
            [1, 2, $fenster[0], $fenster[1]],
        );
        $c = new DispositionPersonConstraints();

        $this->assertTrue($c->hasOpenGastAbsage($this->db, 2, $fenster[0], $fenster[1]));
        $this->assertFalse($c->hasOpenGastAbsage($this->db, 2, $fenster[0], $fenster[1], 1));
    }

    public function testHasOpenGastAbsageStillSeesHoldOnOtherRehearsal(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite Probe', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        $fenster = (new DispositionKalender())->band(['day' => '2026-11-16', 'start' => '10:00', 'end' => '11:00']);
        (new Db())->q(
            $this->db,
            'INSERT INTO guest_hold(rehearsal,person,a,b) VALUES (1,2,?,?), (2,2,?,?)',
            [$fenster[0], $fenster[1], $fenster[0], $fenster[1]],
        );
        $c = new DispositionPersonConstraints();

        // Excepting rehearsal 1 must still see the open hold on rehearsal 2 (kills dropped except bind).
        $this->assertTrue($c->hasOpenGastAbsage($this->db, 2, $fenster[0], $fenster[1], 1));
    }

    public function testOverlappingProbeTitleFindsPersonSlot(): void
    {
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 2],
        );
        $fenster = (new DispositionKalender())->band(['day' => '2026-11-16', 'start' => '10:15', 'end' => '10:45']);
        $c = new DispositionPersonConstraints();

        $this->assertSame('Andere Probe', $c->overlappingProbeTitle($this->db, '2026-11-16', 2, $fenster[0], $fenster[1]));
        $frei = (new DispositionKalender())->band(['day' => '2026-11-16', 'start' => '12:00', 'end' => '12:30']);
        $this->assertNull($c->overlappingProbeTitle($this->db, '2026-11-16', 2, $frei[0], $frei[1]));
        // Morning window must stay free — kills schnitt($x[0], $x[2], …) using person id as start.
        $morgen = (new DispositionKalender())->band(['day' => '2026-11-16', 'start' => '08:00', 'end' => '08:30']);
        $this->assertNull($c->overlappingProbeTitle($this->db, '2026-11-16', 2, $morgen[0], $morgen[1]));
    }
}
