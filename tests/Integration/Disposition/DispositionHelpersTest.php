<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\Disposition\DispositionHelpers;
use Theater\Disposition\DispositionKalender;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\DispoFehler;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(DispositionHelpers::class)]
final class DispositionHelpersTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-helpers-');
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
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Slot-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testNummernExpandsPersonSlotToProbeWindow(): void
    {
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 2],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        $this->assertCount(1, $slots);
        $this->assertSame(2, $slots[0][0]);
        $this->assertSame((new DispositionKalender())->band($rehearsal)[0], $slots[0][1]);
        $this->assertSame((new DispositionKalender())->band($rehearsal)[1], $slots[0][2]);
        $this->assertSame('R', $slots[0][6]);
    }

    public function testWrappersMatchHelpers(): void
    {
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 2],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);
        $helpers = new DispositionHelpers();

        $this->assertSame($helpers->nummern($this->db, $rehearsal), (new DispositionHelpers())->nummern($this->db, $rehearsal));
        $this->assertSame($helpers->np($rehearsal, ['studio' => 0]), (new DispositionHelpers())->np($rehearsal, ['studio' => 0]));
    }

    public function testAufrufUsesCalledWhenFrozen(): void
    {
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe) VALUES (1,1,?,1)', ['1']);
        (new Db())->q($this->db, 'INSERT INTO frozen VALUES (1)');
        (new Db())->q($this->db, 'INSERT INTO called VALUES (1,2)');

        $ids = (new DispositionHelpers())->aufruf($this->db, [
            'id' => 1,
            'rehearsal' => 1,
            'troupe' => 1,
        ]);

        $this->assertSame([2], array_map(intval(...), $ids));
    }

    public function testAufrufReadsMembersRespectingExclusion(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Andere', 0]);
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [3]);
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe) VALUES (1,1,?,1)', ['1']);
        (new Db())->q($this->db, 'INSERT INTO exclusion VALUES (1,3)');

        $ids = (new DispositionHelpers())->aufruf($this->db, [
            'id' => 1,
            'rehearsal' => 1,
            'troupe' => 1,
        ]);

        $this->assertSame([2], array_map(intval(...), $ids));
    }

    public function testNummernSkipsRecordedAndAddsMaskAndTechnik(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Insp', 0]);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (4,?,?)', ['Stunt', 0]);
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,15)', ['de']);
        (new Db())->q(
            $this->db,
            'UPDATE rehearsal SET order_fixed=1,cues=1,insp=3,stunt=1,full_run=1,stunt_coord=4 WHERE id=1',
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['1', 1, 0, 30],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,1)',
            ['2', 2],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);
        $kinds = array_column($slots, 6);
        $this->assertContains('R', $kinds);
        $this->assertContains('M', $kinds);
        $people = array_map(intval(...), array_column($slots, 0));
        $this->assertContains(2, $people);
        $this->assertContains(3, $people);
        $this->assertContains(4, $people);
    }

    public function testBestellFensterOutsideProbeThrows(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['1', 1, 0, 90],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Ein Bestellfenster liegt außerhalb der Probe.');
        (new DispositionHelpers())->nummern($this->db, $rehearsal);
    }

    public function testNpForTechnikWithFogStudio(): void
    {
        $helpers = new DispositionHelpers();
        $this->assertSame(0, $helpers->np(['kind' => 'L', 'fog' => 1], ['studio' => 1]));
        $this->assertSame(15, $helpers->np(['kind' => 'T', 'fog' => 0], ['studio' => 1]));
        $this->assertSame(30, $helpers->np(['kind' => 'T', 'fog' => 1], ['studio' => 1]));
        $this->assertSame(15, $helpers->np(['kind' => 'T', 'fog' => 1], ['studio' => 0]));
    }

    public function testRoleWithoutActiveCastIsSkipped(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',NULL)");
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->assertSame([], (new DispositionHelpers())->nummern($this->db, $rehearsal));
    }

    public function testNummernExpandsTroupeSlotViaAufruf(): void
    {
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,troupe,costume,recorded) VALUES (1,?,1,0,0)', ['1']);
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        $this->assertCount(1, $slots);
        $this->assertSame(2, (int) $slots[0][0]);
        $this->assertSame('R', $slots[0][6]);
    }
}
