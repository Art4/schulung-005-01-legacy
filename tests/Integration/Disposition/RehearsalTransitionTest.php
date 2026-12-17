<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Rehearsal\RehearsalTransition;
use Theater\Disposition\DispositionHelpers;
use Theater\Disposition\DispositionLookups;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(RehearsalTransition::class)]
final class RehearsalTransitionTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-trans-');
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
            'Probe 2', 2, 0, 0, 0,
        ]);
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testBuildingGapBlocksTightBackToBack(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:05', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );

        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $other = (new Db())->one(
            $this->db,
            'SELECT t.*, x.building, x.public_passage, x.studio FROM rehearsal t JOIN room x ON x.id=t.room WHERE t.id=?',
            [1],
        );
        $this->assertNotNull($rehearsal);
        $this->assertNotNull($other);
        $r0 = (new DispositionLookups())->raum($this->db, $rehearsal['room']);
        $xx = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge(
            $this->db,
            $rehearsal,
            $r0,
            $xx,
            $other,
        );
    }

    public function testEarlierCurrentKeepsPairingOrder(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Spaeter', 1, '2026-11-16', '11:05', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Frueher', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );

        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $other = (new Db())->one(
            $this->db,
            'SELECT t.*, x.building, x.public_passage, x.studio FROM rehearsal t JOIN room x ON x.id=t.room WHERE t.id=?',
            [1],
        );
        $this->assertNotNull($rehearsal);
        $this->assertNotNull($other);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Spaeter“.');

        (new RehearsalTransition())->assertPersonenUebergaenge(
            $this->db,
            $rehearsal,
            (new DispositionLookups())->raum($this->db, $rehearsal['room']),
            (new DispositionHelpers())->nummern($this->db, $rehearsal),
            $other,
        );
    }

    public function testDifferentPersonSkipsPairing(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Andere', 0]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:05', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 3, null, null, null, 0, 0],
        );

        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $other = (new Db())->one(
            $this->db,
            'SELECT t.*, x.building, x.public_passage, x.studio FROM rehearsal t JOIN room x ON x.id=t.room WHERE t.id=?',
            [1],
        );
        $this->assertNotNull($rehearsal);
        $this->assertNotNull($other);

        (new RehearsalTransition())->assertPersonenUebergaenge(
            $this->db,
            $rehearsal,
            (new DispositionLookups())->raum($this->db, $rehearsal['room']),
            (new DispositionHelpers())->nummern($this->db, $rehearsal),
            $other,
        );

        $this->assertTrue(true);
    }

    public function testLaterSlotAsFirstSwapsPairingOrder(): void
    {
        // Current probe ends after the other starts → aa[1] > bb[1] swaps pairing (line 53).
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Andere', 1, '2026-11-16', '10:00', '11:00', 2],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Aktuell', 1, '2026-11-16', '10:50', '12:00', 1],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );

        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $other = (new Db())->one(
            $this->db,
            'SELECT t.*, x.building, x.public_passage, x.studio FROM rehearsal t JOIN room x ON x.id=t.room WHERE t.id=?',
            [1],
        );
        $this->assertNotNull($rehearsal);
        $this->assertNotNull($other);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Andere“.');

        (new RehearsalTransition())->assertPersonenUebergaenge(
            $this->db,
            $rehearsal,
            (new DispositionLookups())->raum($this->db, $rehearsal['room']),
            (new DispositionHelpers())->nummern($this->db, $rehearsal),
            $other,
        );
    }

    public function testPublicPassageUsesAdmissionWindowMinutes(): void
    {
        (new Db())->q($this->db, 'UPDATE room SET building=1, public_passage=1 WHERE id IN (1,2)');
        (new Db())->q($this->db, "INSERT INTO admission(day,start,end) VALUES ('2026-11-16','10:55','11:10')");
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:05', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );

        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $other = (new Db())->one(
            $this->db,
            'SELECT t.*, x.building, x.public_passage, x.studio FROM rehearsal t JOIN room x ON x.id=t.room WHERE t.id=?',
            [1],
        );
        $this->assertNotNull($rehearsal);
        $this->assertNotNull($other);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge(
            $this->db,
            $rehearsal,
            (new DispositionLookups())->raum($this->db, $rehearsal['room']),
            (new DispositionHelpers())->nummern($this->db, $rehearsal),
            $other,
        );
    }

    public function testKlausNeedsThirtyMinutesAfterScenicProbe(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (1,?,?)', ['Klaus Kinski', 1]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','R')",
            ['Szenisch', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,approved) VALUES (2,?,?,?,?,?,?,'B','L',1)",
            ['Danach', 1, '2026-11-16', '11:20', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 1, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 1, null, null, null, 0, 0],
        );

        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $other = (new Db())->one(
            $this->db,
            'SELECT t.*, x.building, x.public_passage, x.studio FROM rehearsal t JOIN room x ON x.id=t.room WHERE t.id=?',
            [1],
        );
        $this->assertNotNull($rehearsal);
        $this->assertNotNull($other);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Klaus Kinski kollidiert mit „Szenisch“.');

        (new RehearsalTransition())->assertPersonenUebergaenge(
            $this->db,
            $rehearsal,
            (new DispositionLookups())->raum($this->db, $rehearsal['room']),
            (new DispositionHelpers())->nummern($this->db, $rehearsal),
            $other,
        );
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<string, mixed>, 2: array<string, mixed>, 3: list<array<int, mixed>>}
     */
    private function transitionFixture(int $currentId, int $otherId): array
    {
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [$currentId]);
        $other = (new Db())->one(
            $this->db,
            'SELECT t.*, x.building, x.public_passage, x.studio FROM rehearsal t JOIN room x ON x.id=t.room WHERE t.id=?',
            [$otherId],
        );
        $this->assertNotNull($rehearsal);
        $this->assertNotNull($other);

        return [
            $rehearsal,
            (new DispositionLookups())->raum($this->db, $rehearsal['room']),
            $other,
            (new DispositionHelpers())->nummern($this->db, $rehearsal),
        ];
    }

    public function testBuildingGapOfElevenMinutesBlocksWithoutCostume(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:11', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
    }

    public function testBuildingGapOfExactlyTwelveMinutesAllowsWithoutCostume(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:12', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
        $this->assertTrue(true);
    }

    public function testBuildingGapOfTwentyFourMinutesBlocksWithCostume(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:24', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 1, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
    }

    public function testBuildingGapOfTwentyFourMinutesBlocksWithCostumeOnLaterSlotOnly(): void
    {
        // Costume only on $b so $b[3]→$b[4] (role null) would drop to the 12-minute path and allow.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:24', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 1, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
    }

    public function testBuildingGapOfExactlyTwentyFiveMinutesAllowsWithCostumeOnEitherSide(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:25', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 1, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
        $this->assertTrue(true);
    }

    public function testSameRoomPublicPassageGapOfFourMinutesAllows(): void
    {
        // Same room must not take the public-passage branch; (room!= || public_passage) would demand 5 minutes and block.
        (new Db())->q($this->db, 'UPDATE room SET building=1, public_passage=1 WHERE id=1');
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:04', '12:00', 1],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
        $this->assertTrue(true);
    }

    public function testPublicPassageGapOfFourMinutesBlocksWithoutAdmission(): void
    {
        (new Db())->q($this->db, 'UPDATE room SET building=1, public_passage=1 WHERE id IN (1,2)');
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:04', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
    }

    public function testPublicPassageGapOfExactlyFiveMinutesAllowsWithoutAdmission(): void
    {
        (new Db())->q($this->db, 'UPDATE room SET building=1, public_passage=1 WHERE id IN (1,2)');
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:05', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
        $this->assertTrue(true);
    }

    public function testPublicPassageAdmissionRaisesGapToTwelveMinutesBoundary(): void
    {
        (new Db())->q($this->db, 'UPDATE room SET building=1, public_passage=1 WHERE id IN (1,2)');
        (new Db())->q($this->db, "INSERT INTO admission(day,start,end) VALUES ('2026-11-16','10:55','11:10')");
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:12', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
        $this->assertTrue(true);
    }

    public function testPublicPassageAdmissionElevenMinutesStillBlocks(): void
    {
        // Discriminates admission n=12 from n=11: allow-at-12 and reject-at-5 both pass with 11.
        (new Db())->q($this->db, 'UPDATE room SET building=1, public_passage=1 WHERE id IN (1,2)');
        (new Db())->q($this->db, "INSERT INTO admission(day,start,end) VALUES ('2026-11-16','10:55','11:10')");
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:11', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
    }

    public function testPublicPassageAdmissionStartingFourMinutesAfterEndStillRaisesTwelve(): void
    {
        // Discriminates schnitt($a[2], $a[2]+5) from +4: admission at end+4 overlaps only the 5-minute window.
        (new Db())->q($this->db, 'UPDATE room SET building=1, public_passage=1 WHERE id IN (1,2)');
        (new Db())->q($this->db, "INSERT INTO admission(day,start,end) VALUES ('2026-11-16','11:04','11:10')");
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:11', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
    }

    public function testPublicPassageAdmissionStartingFiveMinutesAfterEndKeepsFiveMinuteAllow(): void
    {
        // Discriminates schnitt($a[2], $a[2]+5) from +6: admission at end+5 must not raise the gap to 12.
        (new Db())->q($this->db, 'UPDATE room SET building=1, public_passage=1 WHERE id IN (1,2)');
        (new Db())->q($this->db, "INSERT INTO admission(day,start,end) VALUES ('2026-11-16','11:05','11:20')");
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:05', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
        $this->assertTrue(true);
    }

    public function testKlausAllowsExactlyThirtyMinutesAfterScenicProbe(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (1,?,?)', ['Klaus Kinski', 1]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','R')",
            ['Szenisch', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,approved) VALUES (2,?,?,?,?,?,?,'B','L',1)",
            ['Danach', 1, '2026-11-16', '11:30', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 1, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 1, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
        $this->assertTrue(true);
    }

    public function testKlausNeedsTwentyNineMinutesStillBlocksAfterScenicProbe(): void
    {
        // Discriminates max($n, 30) from max($n, 29): allow-at-30 and reject-at-20 both pass with 29.
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (1,?,?)', ['Klaus Kinski', 1]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','R')",
            ['Szenisch', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,approved) VALUES (2,?,?,?,?,?,?,'B','L',1)",
            ['Danach', 1, '2026-11-16', '11:29', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 1, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 1, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Klaus Kinski kollidiert mit „Szenisch“.');

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
    }

    public function testKlausThirtyMinutesDoesNotApplyToNonKlaus(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','R')",
            ['Szenisch', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Danach', 1, '2026-11-16', '11:12', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
        $this->assertTrue(true);
    }

    public function testContinueSkipsMismatchedPersonThenChecksNextSlot(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Andere', 0]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:05', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,1,?,?,?,?,?,?,?,?)',
            ['2', null, 3, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (3,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
    }

    public function testEqualStartTimesKeepCurrentAsFirstInPairing(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Andere', 1, '2026-11-16', '10:00', '10:30', 2],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Aktuell', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Andere“.');

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
    }

    public function testContinueSkipsMismatchedCurrentSlotBeforeMatchingPerson(): void
    {
        // xx order: other person first, then Akteur. break-on-mismatch would skip Akteur and miss the clash.
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Andere', 0]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:05', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['x', null, 3, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (3,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);
        $this->assertSame(3, (int) $xx[0][0]);
        $this->assertSame(2, (int) $xx[1][0]);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
    }

    public function testEarlierCurrentWithTwelveMinuteBuildingGapAllows(): void
    {
        // Current starts earlier so uebergangPaarung takes the <= branch; ReturnRemoval would swap and throw.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Spaeter', 1, '2026-11-16', '11:12', '12:00', 2],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Frueher', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        [$rehearsal, $r0, $other, $xx] = $this->transitionFixture(2, 1);

        (new RehearsalTransition())->assertPersonenUebergaenge($this->db, $rehearsal, $r0, $xx, $other);
        $this->assertTrue(true);
    }

}
