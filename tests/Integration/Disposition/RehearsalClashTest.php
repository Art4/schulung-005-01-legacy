<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Rehearsal\RehearsalClash;
use Theater\Disposition\DispositionHelpers;
use Theater\Disposition\DispositionKalender;
use Theater\Disposition\DispositionLookups;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(RehearsalClash::class)]
final class RehearsalClashTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-clash-');
        self::assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        self::assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 0, 0,
        ]);
        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (2,?,?,?,?,?)', [
            'Probe 2', 1, 0, 0, 1,
        ]);
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        (new Db())->q($this->db, 'INSERT INTO prop(id,name) VALUES (1,?)', ['Schädel']);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: array{0: int, 1: int}, 3: list<array<int, mixed>>}
     */
    private function collectArgs(int $rehearsalId): array
    {
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [$rehearsalId]);
        self::assertNotNull($rehearsal);
        $r0 = (new DispositionLookups())->raum($this->db, $rehearsal['room']);
        self::assertNotNull($r0);

        return [$rehearsal, $r0, (new DispositionKalender())->band($rehearsal), (new DispositionHelpers())->nummern($this->db, $rehearsal)];
    }

    public function testConfirmedRoomClashThrows(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '10:30', '11:30', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Erste“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);
    }

    public function testOverrideReturnsCollidingVormerkung(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Vormerk', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Bestätigt', 1, '2026-11-16', '10:30', '11:30', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $w = (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 1);

        self::assertCount(1, $w);
        self::assertSame(1, (int) $w[0]['id']);
        self::assertSame('Vormerk', $w[0]['title']);
    }

    public function testTechnikBufferBlocksAdjacentRoomUse(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','T')",
            ['Technik', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Danach', 1, '2026-11-16', '11:10', '12:00', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Technik“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);
    }

    public function testSharedSetupDropsBuffersBetweenTechnikProbes(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (1,?,?,?,?,?,?,'B','T',?)",
            ['Technik A', 1, '2026-11-16', '10:00', '11:00', 1, 'Wald'],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (2,?,?,?,?,?,?,'B','T',?)",
            ['Technik B', 1, '2026-11-16', '11:00', '12:00', 1, 'Wald'],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $w = (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);

        self::assertSame([], $w);
    }

    public function testSharedSetupEarlierProbeDropsOwnNachlauf(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (1,?,?,?,?,?,?,'B','T',?)",
            ['Technik B', 1, '2026-11-16', '11:00', '12:00', 1, 'Wald'],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (2,?,?,?,?,?,?,'B','T',?)",
            ['Technik A', 1, '2026-11-16', '10:00', '11:00', 1, 'Wald'],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $w = (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);

        self::assertSame([], $w);
    }

    public function testFogStudioKeepsThirtyMinuteBufferDespiteSharedSetup(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup,fog) VALUES (1,?,?,?,?,?,?,'B','T',?,1)",
            ['Nebel A', 1, '2026-11-16', '10:00', '11:00', 2, 'Wald'],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (2,?,?,?,?,?,?,'B','T',?)",
            ['Nebel B', 1, '2026-11-16', '11:20', '12:00', 2, 'Wald'],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Nebel A“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);
    }

    public function testOriginalrequisiteClashThrows(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (1,?,?,?,?,?,?,'B','F',1)",
            ['Foto A', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (2,?,?,?,?,?,?,'B','F',1)",
            ['Foto B', 1, '2026-11-16', '10:30', '11:30', 2],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Die Originalrequisite ist für „Foto A“ reserviert.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);
    }

    public function testNonOverlappingSameRoomIsAllowed(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Frueh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spaet', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        self::assertSame(
            [],
            (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0),
        );
    }
}
