<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\Disposition\DispositionKalender;
use Theater\DispoFehler;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Rehearsal\RehearsalGuard;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(RehearsalGuard::class)]
final class RehearsalGuardTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-pruef-');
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
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Ensemble', 0]);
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
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Leseprobe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $result = (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);

        $this->assertSame([], $result);
    }

    public function testConfirmedBarefootWithoutFloorOkIsBlocked(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,barefoot) VALUES (1,?,?,?,?,?,?,'B','R',1)",
            ['Barfuß', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Die Bodenfreigabe für diese Probe fehlt.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testAssertAllowedAllowsVormerkungWithoutClash(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Leseprobe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testConfirmedRoomClashIsBlocked(): void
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
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Erste“.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testConfirmedCuesWithoutInspIsBlocked(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,cues) VALUES (1,?,?,?,?,?,?,'B','R',1)",
            ['Zeichen', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für die technischen Zeichen fehlt die Inspizienz.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testConfirmedStuntFullRunWithoutCoordIsBlocked(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,stunt,full_run) VALUES (1,?,?,?,?,?,?,'B','R',1,1)",
            ['Stunt', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für den vollständigen Durchlauf fehlt die Stuntkoordination.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testKlausKinskiMondayMorningNeedsApproval(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (1,?,?)', ['Klaus Kinski', 1]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Montag', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,1)', ['1']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für Klaus Kinski fehlt die Dispositionsfreigabe.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testConfirmedRoleWithoutSprachfreigabeIsBlocked(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Sprache', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für diese Rolle fehlt die Sprachfreigabe.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testOverlappingDualEinsatzInSameProbeIsBlocked(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (2,1,'Geist','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0), (2,2,?,0)', ['de', 'de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Doppel', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1), (1,?,2)', ['1', '2']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Ensemble hat zwei gleichzeitige Einsätze in dieser Probe.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testOverlappingDifferentPeopleInSameProbeAreAllowed(): void
    {
        // Person match must stay AND-ed with time overlap; OR would block two cast members who share a fenster.
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Partner', 0]);
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (2,1,'Geist','',3)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0), (2,3,?,0)', ['de', 'de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Duo', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1), (1,?,2)', ['1', '2']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testAuxiliaryCollisionIsBlocked(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Maske-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,2)', ['1']);
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '10:00', '10:30', 'Maske'],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Ensemble ist in Maske bestellt.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testEarlierNonOverlappingAuxiliaryIsAllowed(): void
    {
        // Window start must stay $aa[1]; $aa[0] (person id) still "overlaps" any earlier band with b > personId.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Später', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,2)', ['1']);
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '08:00', '09:00', 'Maske'],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testOpenGastAbsageIsBlocked(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Gast', 1]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Andere', 1, '2026-11-16', '09:00', '09:30', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Neue', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $hold = (new DispositionKalender())->band(['day' => '2026-11-16', 'start' => '10:00', 'end' => '11:00']);
        (new Db())->q(
            $this->db,
            'INSERT INTO guest_hold(rehearsal,person,a,b) VALUES (1,3,?,?)',
            [$hold[0], $hold[1]],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (2,?,3)', ['1']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Beim Gast Gast ist eine Absage noch offen.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testEarlierNonOverlappingOpenGastAbsageIsAllowed(): void
    {
        // guest_hold from must stay $aa[1]; $aa[0] makes b > personId match any earlier open hold.
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Gast', 1]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früher', 1, '2026-11-16', '08:00', '09:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Später', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $hold = (new DispositionKalender())->band(['day' => '2026-11-16', 'start' => '08:00', 'end' => '09:00']);
        (new Db())->q(
            $this->db,
            'INSERT INTO guest_hold(rehearsal,person,a,b) VALUES (1,3,?,?)',
            [$hold[0], $hold[1]],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (2,?,3)', ['1']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testOverlappingDualEinsatzSameSceneIsBlocked(): void
    {
        // Role compare must stay $bb[4]; $bb[5] (scene) makes role 1 loosely equal scene '1'.
        // Geist slot first so the later Hamlet row is aa: original 1!=2 throws; mutant 1!='1' does not.
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (2,1,'Geist','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0), (2,2,?,0)', ['de', 'de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['DoppelSameScene', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,2), (1,?,1)', ['1', '1']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Ensemble hat zwei gleichzeitige Einsätze in dieser Probe.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testOverlappingDualEinsatzEmptySceneIsBlocked(): void
    {
        // Role truthiness must stay $aa[4]; $aa[5] (empty scene) is falsy and drops the role-clash branch.
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (2,1,'Geist','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0), (2,2,?,0)', ['de', 'de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['DoppelEmptyScene', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, "INSERT INTO slot(rehearsal,scene,role) VALUES (1,'',1), (1,'',2)");
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Ensemble hat zwei gleichzeitige Einsätze in dieser Probe.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testVormerkungBarefootWithoutFloorOkIsAllowed(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,barefoot) VALUES (1,?,?,?,?,?,?,'V','R',1)",
            ['Vormerk Barfuß', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testConfirmedBarefootLeseprobeWithoutFloorOkIsAllowed(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,barefoot) VALUES (1,?,?,?,?,?,?,'B','L',1)",
            ['Barfuß Lesen', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testConfirmedStuntWithoutFullRunIsAllowed(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,stunt) VALUES (1,?,?,?,?,?,?,'B','R',1)",
            ['Stunt ohne Durchlauf', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testConfirmedFullRunWithoutStuntIsAllowed(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,full_run) VALUES (1,?,?,?,?,?,?,'B','R',1)",
            ['Durchlauf ohne Stunt', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testConfirmedCuesWithInspIsAllowed(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (4,?,?)', ['Insp', 0]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,cues,insp) VALUES (1,?,?,?,?,?,?,'B','R',1,4)",
            ['Zeichen ok', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testKlausKinskiMondayAtExactlyElevenIsAllowedWithoutApproval(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (1,?,?)', ['Klaus Kinski', 1]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Montag elf', 1, '2026-11-16', '11:00', '12:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,1)', ['1']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testKlausKinskiMondayAtTenFiftyNineNeedsApproval(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (1,?,?)', ['Klaus Kinski', 1]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Montag vor elf', 1, '2026-11-16', '10:59', '11:30', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,1)', ['1']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für Klaus Kinski fehlt die Dispositionsfreigabe.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testKlausKinskiMondayMorningOvernightStillNeedsApproval(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (1,?,?)', ['Klaus Kinski', 1]);
        // end < start → +24h (Geschäftsregel overnight); weekday must use start, not Tuesday end.
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Montag über Mitternacht', 1, '2026-11-16', '10:00', '02:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,1)', ['1']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für Klaus Kinski fehlt die Dispositionsfreigabe.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testNonKlausMondayMorningNeedsNoApproval(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Montag', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,2)', ['1']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testOverlappingSameRoleSameKindIsAllowed(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0)', ['de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Gleich', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1), (1,?,1)', ['1', '2']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testOverlappingPersonAndRoleSlotsForSamePersonAreAllowed(): void
    {
        // Both-roles AND is required: OR would treat person-only vs role as dual Einsatz.
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0)', ['de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Gemischt', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,2)', ['P']);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['R']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new RehearsalGuard())->assertAllowed($this->db, $rehearsal));
    }

    public function testDefaultOverrideDoesNotSwallowConfirmedClash(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Vormerk', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Aktuell', 1, '2026-11-16', '10:30', '11:30', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Raumbelegung kollidiert mit „Vormerk“.');

        (new RehearsalGuard())->assertAllowed($this->db, $rehearsal);
    }

    public function testExplicitOverrideReturnsCollidingVormerkung(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Vormerk', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Aktuell', 1, '2026-11-16', '10:30', '11:30', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $this->assertNotNull($rehearsal);

        $w = (new RehearsalGuard())->assertAllowed($this->db, $rehearsal, 1);

        $this->assertCount(1, $w);
        $this->assertSame('Vormerk', $w[0]['title']);
    }
}
