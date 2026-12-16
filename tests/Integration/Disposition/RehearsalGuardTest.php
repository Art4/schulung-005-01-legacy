<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use RehearsalGuard;

#[Medium]
#[CoversClass(RehearsalGuard::class)]
final class RehearsalGuardTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';
        require_once dirname(__DIR__, 3) . '/src/RehearsalClash.php';
        require_once dirname(__DIR__, 3) . '/src/RehearsalGuard.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-pruef-');
        self::assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/src/schema.sql');
        self::assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 0, 0,
        ]);
        q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Ensemble', 0]);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testVormerkungWithoutSlotsIsAllowed(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Leseprobe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $result = pruef($this->db, $rehearsal);

        self::assertSame([], $result);
    }

    public function testConfirmedBarefootWithoutFloorOkIsBlocked(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,barefoot) VALUES (1,?,?,?,?,?,?,'B','R',1)",
            ['Barfuß', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Die Bodenfreigabe für diese Probe fehlt.');

        pruef($this->db, $rehearsal);
    }

    public function testGuardMatchesPruefWrapper(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Leseprobe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $viaWrapper = pruef($this->db, $rehearsal);
        $viaGuard = (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);

        self::assertSame($viaWrapper, $viaGuard);
    }

    public function testConfirmedRoomClashIsBlocked(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '10:30', '11:30', 1],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        self::assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Erste“.');

        pruef($this->db, $rehearsal);
    }

    public function testConfirmedCuesWithoutInspIsBlocked(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,cues) VALUES (1,?,?,?,?,?,?,'B','R',1)",
            ['Zeichen', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für die technischen Zeichen fehlt die Inspizienz.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testConfirmedStuntFullRunWithoutCoordIsBlocked(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,stunt,full_run) VALUES (1,?,?,?,?,?,?,'B','R',1,1)",
            ['Stunt', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für den vollständigen Durchlauf fehlt die Stuntkoordination.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testKlausKinskiMondayMorningNeedsApproval(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (1,?,?)', ['Klaus Kinski', 1]);
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Montag', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,1)', ['1']);
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für Klaus Kinski fehlt die Dispositionsfreigabe.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testConfirmedRoleWithoutSprachfreigabeIsBlocked(): void
    {
        q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Sprache', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für diese Rolle fehlt die Sprachfreigabe.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testOverlappingDualEinsatzInSameProbeIsBlocked(): void
    {
        q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (2,1,'Geist','',2)");
        q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0), (2,2,?,0)', ['de', 'de']);
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Doppel', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1), (1,?,2)', ['1', '2']);
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Ensemble hat zwei gleichzeitige Einsätze in dieser Probe.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testAuxiliaryCollisionIsBlocked(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Maske-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,2)', ['1']);
        q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '10:00', '10:30', 'Maske'],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Ensemble ist in Maske bestellt.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testOpenGastAbsageIsBlocked(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Gast', 1]);
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Andere', 1, '2026-11-16', '09:00', '09:30', 1],
        );
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Neue', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $hold = band(['day' => '2026-11-16', 'start' => '10:00', 'end' => '11:00']);
        q(
            $this->db,
            'INSERT INTO guest_hold(rehearsal,person,a,b) VALUES (1,3,?,?)',
            [$hold[0], $hold[1]],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (2,?,3)', ['1']);
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        self::assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Beim Gast Gast ist eine Absage noch offen.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }
}
