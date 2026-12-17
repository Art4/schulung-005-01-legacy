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
        $this->assertNotNull($rehearsal);
        $r0 = (new DispositionLookups())->raum($this->db, $rehearsal['room']);
        $this->assertNotNull($r0);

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

        $this->assertCount(1, $w);
        $this->assertSame(1, (int) $w[0]['id']);
        $this->assertSame('Vormerk', $w[0]['title']);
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

        $this->assertSame([], $w);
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

        $this->assertSame([], $w);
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

    public function testFogStudioEarlierCurrentKeepsThirtyMinuteNachlaufDespiteSharedSetup(): void
    {
        // Current earlier fog Technik: shared setup must keep x=30; $x !== 30 → 29/31 would drop nachlauf and free 11:20.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (1,?,?,?,?,?,?,'B','T',?)",
            ['Nebel B', 1, '2026-11-16', '11:20', '12:00', 2, 'Wald'],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup,fog) VALUES (2,?,?,?,?,?,?,'B','T',?,1)",
            ['Nebel A', 1, '2026-11-16', '10:00', '11:00', 2, 'Wald'],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Nebel B“.');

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

    public function testOriginalrequisiteClashThrowsWithEarlierCurrent(): void
    {
        // Earlier Foto as current: zero-width schnitt($z[0],$z[0],…) / $p[1],$p[1] miss the overlap that full windows catch.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (1,?,?,?,?,?,?,'B','F',1)",
            ['Foto B', 1, '2026-11-16', '10:30', '11:30', 2],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (2,?,?,?,?,?,?,'B','F',1)",
            ['Foto A', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Die Originalrequisite ist für „Foto B“ reserviert.');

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

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testTechnikVorlaufOfCurrentBlocksAtNineteenMinutes(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Vorher', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','T')",
            ['Technik', 1, '2026-11-16', '11:19', '12:00', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Vorher“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);
    }

    public function testTechnikVorlaufOfCurrentAllowsAtExactlyTwentyMinutes(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Vorher', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','T')",
            ['Technik', 1, '2026-11-16', '11:20', '12:00', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testTechnikVorlaufOfOtherBlocksAtNineteenMinutes(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','T')",
            ['Technik', 1, '2026-11-16', '11:00', '12:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Davor', 1, '2026-11-16', '10:00', '10:41', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Technik“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);
    }

    public function testTechnikVorlaufOfOtherAllowsAtExactlyTwentyMinutes(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','T')",
            ['Technik', 1, '2026-11-16', '11:00', '12:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Davor', 1, '2026-11-16', '10:00', '10:40', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testLeseprobeHasNoTechnikVorlaufAtTightGap(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Vorher', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Danach', 1, '2026-11-16', '11:00', '12:00', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testSharedSetupRequiresSameProduction(): void
    {
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (2,?,?)', ['Macbeth', 'de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (1,?,?,?,?,?,?,'B','T',?)",
            ['Technik A', 1, '2026-11-16', '10:00', '11:00', 1, 'Wald'],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (2,?,?,?,?,?,?,'B','T',?)",
            ['Technik B', 2, '2026-11-16', '11:10', '12:00', 1, 'Wald'],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Technik A“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);
    }

    public function testSharedSetupEmptyDoesNotDropBuffers(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (1,?,?,?,?,?,?,'B','T',?)",
            ['Technik A', 1, '2026-11-16', '10:00', '11:00', 1, ''],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (2,?,?,?,?,?,?,'B','T',?)",
            ['Technik B', 1, '2026-11-16', '11:10', '12:00', 1, ''],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Technik A“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);
    }

    public function testFogStudioKeepsThirtyMinuteBufferAtExactBoundaryWhenShared(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup,fog) VALUES (1,?,?,?,?,?,?,'B','T',?,1)",
            ['Nebel A', 1, '2026-11-16', '10:00', '11:00', 2, 'Wald'],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (2,?,?,?,?,?,?,'B','T',?)",
            ['Nebel B', 1, '2026-11-16', '11:30', '12:00', 2, 'Wald'],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testOverrideIgnoredWhenProbeNotConfirmed(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Vormerk', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'V','L')",
            ['Andere', 1, '2026-11-16', '10:30', '11:30', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Vormerk“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, false, 1);
    }

    public function testOverrideIgnoredWhenOtherIsConfirmed(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Bestätigt', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Aktuell', 1, '2026-11-16', '10:30', '11:30', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Bestätigt“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 1);
    }

    public function testOverrideCollectsMultipleVormerkungen(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Vormerk A', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (3,?,?,?,?,?,?,'V','L')",
            ['Vormerk B', 1, '2026-11-16', '10:15', '10:45', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Bestätigt', 1, '2026-11-16', '10:20', '11:20', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $w = (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 1);

        $this->assertCount(2, $w);
        $titles = array_map(static fn (array $row): string => (string) $row['title'], $w);
        sort($titles);
        $this->assertSame(['Vormerk A', 'Vormerk B'], $titles);
    }

    public function testOverrideStillChecksPersonenUebergaengeOnOtherProbe(): void
    {
        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (3,?,?,?,?,?)', [
            'Probe 3', 2, 0, 0, 0,
        ]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Vormerk', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (3,?,?,?,?,?,?,'B','L')",
            ['Weg', 1, '2026-11-16', '11:05', '12:00', 3],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Aktuell', 1, '2026-11-16', '10:30', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,3,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Weg“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 1);
    }

    public function testOriginalrequisiteNonFotoDoesNotClash(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (1,?,?,?,?,?,?,'B','L',1)",
            ['Lese', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (2,?,?,?,?,?,?,'B','F',1)",
            ['Foto', 1, '2026-11-16', '10:30', '11:30', 2],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testOriginalrequisiteDifferentPropsDoNotClash(): void
    {
        (new Db())->q($this->db, 'INSERT INTO prop(id,name) VALUES (2,?)', ['Krone']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (1,?,?,?,?,?,?,'B','F',1)",
            ['Foto A', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (2,?,?,?,?,?,?,'B','F',2)",
            ['Foto B', 1, '2026-11-16', '10:30', '11:30', 2],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testOriginalrequisiteNonOverlappingIsAllowed(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (1,?,?,?,?,?,?,'B','F',1)",
            ['Foto A', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (2,?,?,?,?,?,?,'B','F',1)",
            ['Foto B', 1, '2026-11-16', '12:00', '13:00', 2],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testTechnikNachlaufOfCurrentBlocksLaterProbeAtTenMinutes(): void
    {
        // Current earlier Technik: nachlauf x=15 must extend past end; +x→−x would free the 11:10 start.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Danach', 1, '2026-11-16', '11:10', '12:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','T')",
            ['Technik', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Danach“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);
    }

    public function testTechnikNachlaufOfCurrentAllowsLaterProbeAtExactlyFifteenMinutes(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Danach', 1, '2026-11-16', '11:15', '12:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','T')",
            ['Technik', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testOriginalrequisiteTouchingAtEndpointDoesNotClash(): void
    {
        // Adjacent bands (11:00==11:00) must stay free; schnitt(z0,z0,…) or schnitt(z0,z1,p1,p1) would false-positive.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (1,?,?,?,?,?,?,'B','F',1)",
            ['Foto A', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (2,?,?,?,?,?,?,'B','F',1)",
            ['Foto B', 1, '2026-11-16', '11:00', '12:00', 2],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(2);

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testOriginalrequisiteNonFotoSubjectDoesNotReserveProp(): void
    {
        // Subject is Lese with photo_original set: only kind F reserves the prop. A (kind==F || photo) fold would throw.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (1,?,?,?,?,?,?,'B','L',1)",
            ['Lese', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,photo_original) VALUES (2,?,?,?,?,?,?,'B','F',1)",
            ['Foto', 1, '2026-11-16', '10:30', '11:30', 2],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(1);

        $this->assertSame([], (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0));
    }

    public function testSharedSetupStringOnNonTechnikKeepsTechnikBuffer(): void
    {
        // Matching setup text must not drop the 20-minute Technik nachlauf when the neighbour is not kind T.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (1,?,?,?,?,?,?,'B','T',?)",
            ['Technik', 1, '2026-11-16', '10:00', '11:00', 1, 'Wald'],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,setup) VALUES (2,?,?,?,?,?,?,'B','L',?)",
            ['Lese', 1, '2026-11-16', '11:10', '12:00', 1, 'Wald'],
        );
        [$rehearsal, $r0, $z, $xx] = $this->collectArgs(1);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Lese“.');

        (new RehearsalClash())->collectRaumUndUebergaenge($this->db, $rehearsal, $r0, $z, $xx, true, 0);
    }
}
