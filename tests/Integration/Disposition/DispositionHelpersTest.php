<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\Disposition\DispositionHelpers;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\DispoFehler;
use Theater\Disposition\DispositionSupport;

#[Medium]
#[CoversClass(DispositionHelpers::class)]
final class DispositionHelpersTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/bootstrap/db.php';
        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-helpers-');
        self::assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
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
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        q(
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
        q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 2],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        self::assertCount(1, $slots);
        self::assertSame(2, $slots[0][0]);
        self::assertSame((new DispositionSupport())->band($rehearsal)[0], $slots[0][1]);
        self::assertSame((new DispositionSupport())->band($rehearsal)[1], $slots[0][2]);
        self::assertSame('R', $slots[0][6]);
    }

    public function testWrappersMatchHelpers(): void
    {
        q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 2],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);
        $helpers = new DispositionHelpers();

        self::assertSame($helpers->nummern($this->db, $rehearsal), (new DispositionHelpers())->nummern($this->db, $rehearsal));
        self::assertSame($helpers->np($rehearsal, ['studio' => 0]), (new DispositionHelpers())->np($rehearsal, ['studio' => 0]));
    }

    public function testAufrufUsesCalledWhenFrozen(): void
    {
        q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe) VALUES (1,1,?,1)', ['1']);
        q($this->db, 'INSERT INTO frozen VALUES (1)');
        q($this->db, 'INSERT INTO called VALUES (1,2)');

        $ids = (new DispositionHelpers())->aufruf($this->db, [
            'id' => 1,
            'rehearsal' => 1,
            'troupe' => 1,
        ]);

        self::assertSame([2], array_map('intval', $ids));
    }

    public function testAufrufReadsMembersRespectingExclusion(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Andere', 0]);
        q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        q($this->db, 'INSERT INTO member VALUES (1,?)', [3]);
        q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe) VALUES (1,1,?,1)', ['1']);
        q($this->db, 'INSERT INTO exclusion VALUES (1,3)');

        $ids = (new DispositionHelpers())->aufruf($this->db, [
            'id' => 1,
            'rehearsal' => 1,
            'troupe' => 1,
        ]);

        self::assertSame([2], array_map('intval', $ids));
    }

    public function testNummernSkipsRecordedAndAddsMaskAndTechnik(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Insp', 0]);
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (4,?,?)', ['Stunt', 0]);
        q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,15)', ['de']);
        q(
            $this->db,
            'UPDATE rehearsal SET order_fixed=1,cues=1,insp=3,stunt=1,full_run=1,stunt_coord=4 WHERE id=1',
        );
        q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['1', 1, 0, 30],
        );
        q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,1)',
            ['2', 2],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);
        $kinds = array_column($slots, 6);
        self::assertContains('R', $kinds);
        self::assertContains('M', $kinds);
        $people = array_map('intval', array_column($slots, 0));
        self::assertContains(2, $people);
        self::assertContains(3, $people);
        self::assertContains(4, $people);
    }

    public function testBestellFensterOutsideProbeThrows(): void
    {
        q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['1', 1, 0, 90],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Ein Bestellfenster liegt außerhalb der Probe.');
        (new DispositionHelpers())->nummern($this->db, $rehearsal);
    }

    public function testNpForTechnikWithFogStudio(): void
    {
        $helpers = new DispositionHelpers();
        self::assertSame(0, $helpers->np(['kind' => 'L', 'fog' => 1], ['studio' => 1]));
        self::assertSame(15, $helpers->np(['kind' => 'T', 'fog' => 0], ['studio' => 1]));
        self::assertSame(30, $helpers->np(['kind' => 'T', 'fog' => 1], ['studio' => 1]));
        self::assertSame(15, $helpers->np(['kind' => 'T', 'fog' => 1], ['studio' => 0]));
    }

    public function testRoleWithoutActiveCastIsSkipped(): void
    {
        q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',NULL)");
        q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 1],
        );
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        self::assertSame([], (new DispositionHelpers())->nummern($this->db, $rehearsal));
    }

    public function testNummernExpandsTroupeSlotViaAufruf(): void
    {
        q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        q($this->db, 'INSERT INTO slot(rehearsal,scene,troupe,costume,recorded) VALUES (1,?,1,0,0)', ['1']);
        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        self::assertNotNull($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        self::assertCount(1, $slots);
        self::assertSame(2, (int) $slots[0][0]);
        self::assertSame('R', $slots[0][6]);
    }
}
