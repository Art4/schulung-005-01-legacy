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
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['NurMitglied', 0]);
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [3]);
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe) VALUES (1,1,?,1)', ['1']);
        (new Db())->q($this->db, 'INSERT INTO frozen VALUES (1)');
        (new Db())->q($this->db, 'INSERT INTO called VALUES (1,2)');
        (new Db())->q($this->db, 'INSERT INTO called VALUES (1,3)');

        $ids = array_map(intval(...), (new DispositionHelpers())->aufruf($this->db, [
            'id' => 1,
            'rehearsal' => 1,
            'troupe' => 1,
        ]));
        sort($ids);

        $this->assertSame([2, 3], $ids);
    }

    public function testAufrufFrozenRequiresMatchingRehearsal(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Andere', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['NurMitglied', 0]);
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [3]);
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe) VALUES (1,1,?,1)', ['1']);
        (new Db())->q($this->db, 'INSERT INTO frozen VALUES (2)');
        (new Db())->q($this->db, 'INSERT INTO called VALUES (1,2)');

        $ids = array_map(intval(...), (new DispositionHelpers())->aufruf($this->db, [
            'id' => 1,
            'rehearsal' => 1,
            'troupe' => 1,
        ]));

        $this->assertSame([3], $ids);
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

    public function testAufrufReturnsAllMembersWithoutExclusion(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Andere', 0]);
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [3]);
        (new Db())->q($this->db, 'INSERT INTO slot(id,rehearsal,scene,troupe) VALUES (1,1,?,1)', ['1']);

        $ids = array_map(intval(...), (new DispositionHelpers())->aufruf($this->db, [
            'id' => 1,
            'rehearsal' => 1,
            'troupe' => 1,
        ]));
        sort($ids);

        $this->assertSame([2, 3], $ids);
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
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,1)',
            ['rec', 2],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['1', 1, 0, 30],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);
        [$probeStart, $probeEnd] = (new DispositionKalender())->band($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        $roleRows = array_values(array_filter(
            $slots,
            static fn(array $row): bool => $row[6] === 'R' && (int) $row[0] === 2,
        ));
        $this->assertCount(1, $roleRows);
        $this->assertSame([$probeStart, $probeStart + 30], [(int) $roleRows[0][1], (int) $roleRows[0][2]]);
        $this->assertSame(0, (int) $roleRows[0][3]);
        $this->assertSame(1, (int) $roleRows[0][4]);
        $this->assertSame('1', $roleRows[0][5]);

        $maskRows = array_values(array_filter($slots, static fn(array $row): bool => $row[6] === 'M'));
        $this->assertCount(1, $maskRows);
        $this->assertSame(
            [2, $probeStart - 15, $probeStart, 0, null, '', 'M'],
            [$maskRows[0][0], (int) $maskRows[0][1], (int) $maskRows[0][2], (int) $maskRows[0][3], $maskRows[0][4], $maskRows[0][5], $maskRows[0][6]],
        );

        $techRows = array_values(array_filter(
            $slots,
            static fn(array $row): bool => $row[6] === 'R' && in_array((int) $row[0], [3, 4], true),
        ));
        $this->assertCount(2, $techRows);
        foreach ($techRows as $row) {
            $this->assertSame([$probeStart, $probeEnd, 0, null, '', 'R'], [
                (int) $row[1],
                (int) $row[2],
                (int) $row[3],
                $row[4],
                $row[5],
                $row[6],
            ]);
        }
    }

    public function testNummernContinuesAfterRecordedSlot(): void
    {
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,1)',
            ['rec', 2],
        );
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Spaeter', 0]);
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['live', 3],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        $this->assertCount(1, $slots);
        $this->assertSame(3, (int) $slots[0][0]);
        $this->assertSame('R', $slots[0][6]);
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

    public function testBestellFensterEqualEndpointsThrows(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['1', 1, 10, 10],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Ein Bestellfenster liegt außerhalb der Probe.');
        (new DispositionHelpers())->nummern($this->db, $rehearsal);
    }

    public function testBestellFensterEndingExactlyAtProbeEndIsAccepted(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['1', 1, 0, 60],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);
        [$probeStart, $probeEnd] = (new DispositionKalender())->band($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        $this->assertCount(1, $slots);
        $this->assertSame([$probeStart, $probeEnd], [(int) $slots[0][1], (int) $slots[0][2]]);
    }

    public function testOrderFixedOffIgnoresSlotOffsets(): void
    {
        (new Db())->q($this->db, 'UPDATE rehearsal SET order_fixed=0 WHERE id=1');
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['1', 1, 10, 20],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);
        [$probeStart, $probeEnd] = (new DispositionKalender())->band($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        $this->assertCount(1, $slots);
        $this->assertSame([$probeStart, $probeEnd], [(int) $slots[0][1], (int) $slots[0][2]]);
    }

    public function testOrderFixedWithNullOffsetsUsesFullProbe(): void
    {
        (new Db())->q($this->db, 'UPDATE rehearsal SET order_fixed=1 WHERE id=1');
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);
        [$probeStart, $probeEnd] = (new DispositionKalender())->band($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        $this->assertCount(1, $slots);
        $this->assertSame([$probeStart, $probeEnd], [(int) $slots[0][1], (int) $slots[0][2]]);
    }

    public function testMaskUsesEarliestWindowForSamePersonRole(): void
    {
        (new Db())->q($this->db, 'UPDATE rehearsal SET order_fixed=1 WHERE id=1');
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,20)', ['de']);
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['late', 1, 30, 50],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['early', 1, 10, 25],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);
        $probeStart = (new DispositionKalender())->band($rehearsal)[0];

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);
        $maskRows = array_values(array_filter($slots, static fn(array $row): bool => $row[6] === 'M'));

        $this->assertCount(1, $maskRows);
        $this->assertSame($probeStart + 10 - 20, (int) $maskRows[0][1]);
        $this->assertSame($probeStart + 10, (int) $maskRows[0][2]);
    }

    public function testMaskKeysStaySeparatePerRole(): void
    {
        (new Db())->q($this->db, 'UPDATE rehearsal SET order_fixed=1 WHERE id=1');
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Zweite', 0]);
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (2,1,'Geist','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,20)', ['de']);
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (2,2,?,5)', ['de']);
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['r1', 1, 30, 50],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['r2', 2, 10, 20],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);
        $probeStart = (new DispositionKalender())->band($rehearsal)[0];

        $maskRows = array_values(array_filter(
            (new DispositionHelpers())->nummern($this->db, $rehearsal),
            static fn(array $row): bool => $row[6] === 'M' && (int) $row[0] === 2,
        ));
        usort($maskRows, static fn(array $a, array $b): int => $a[1] <=> $b[1]);

        $this->assertCount(2, $maskRows);
        $this->assertSame([$probeStart + 10 - 5, $probeStart + 10], [(int) $maskRows[0][1], (int) $maskRows[0][2]]);
        $this->assertSame([$probeStart + 30 - 20, $probeStart + 30], [(int) $maskRows[1][1], (int) $maskRows[1][2]]);
    }

    public function testEqualMaskStartsKeepFirstWindow(): void
    {
        (new Db())->q($this->db, 'UPDATE rehearsal SET order_fixed=1 WHERE id=1');
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,15)', ['de']);
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['a', 1, 20, 35],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['b', 1, 20, 40],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);
        $probeStart = (new DispositionKalender())->band($rehearsal)[0];

        $maskRows = array_values(array_filter(
            (new DispositionHelpers())->nummern($this->db, $rehearsal),
            static fn(array $row): bool => $row[6] === 'M',
        ));

        $this->assertCount(1, $maskRows);
        $this->assertSame($probeStart + 20 - 15, (int) $maskRows[0][1]);
    }

    public function testNullPersonInTroupeIsSkippedWithoutStoppingOthers(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Live', 0]);
        // Null-cast role first so a break-on-empty would skip the later live person.
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Leer','',NULL)");
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,costume,recorded) VALUES (1,?,?,0,0)',
            ['empty', 1],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['live', 3],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        $this->assertCount(1, $slots);
        $this->assertSame(3, (int) $slots[0][0]);
    }

    public function testMaskKeysKeepSlashSoPersonRolePairsDoNotCollide(): void
    {
        (new Db())->q($this->db, 'UPDATE rehearsal SET order_fixed=1 WHERE id=1');
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (1,?,?), (12,?,?)', [
            'Eins', 0, 'Zwölf', 0,
        ]);
        // Stammbesetzung via role.active: person 12 on role 3, person 1 on role 23.
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (3,1,'Drei','',12)");
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (23,1,'Dreiundzwanzig','',1)");
        // Without the slash, keys "12"+"3" and "1"+"23" both become "123" and collapse to one mask.
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (3,12,?,20)', ['de']);
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (23,1,?,5)', ['de']);
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['a', 3, 40, 50],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,a,b,costume,recorded) VALUES (1,?,?,?,?,0,0)',
            ['b', 23, 10, 20],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);
        $probeStart = (new DispositionKalender())->band($rehearsal)[0];

        $maskRows = array_values(array_filter(
            (new DispositionHelpers())->nummern($this->db, $rehearsal),
            static fn(array $row): bool => $row[6] === 'M',
        ));
        usort($maskRows, static fn(array $a, array $b): int => ((int) $a[0]) <=> ((int) $b[0]));

        $this->assertCount(2, $maskRows);
        $this->assertSame(1, (int) $maskRows[0][0]);
        $this->assertSame([$probeStart + 10 - 5, $probeStart + 10], [(int) $maskRows[0][1], (int) $maskRows[0][2]]);
        $this->assertSame(12, (int) $maskRows[1][0]);
        $this->assertSame([$probeStart + 40 - 20, $probeStart + 40], [(int) $maskRows[1][1], (int) $maskRows[1][2]]);
    }

    public function testRoleWithoutQualProducesNoMaskWindow(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,role,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 1],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $slots = (new DispositionHelpers())->nummern($this->db, $rehearsal);

        $this->assertCount(1, $slots);
        $this->assertSame('R', $slots[0][6]);
        $this->assertSame([], array_filter($slots, static fn(array $row): bool => $row[6] === 'M'));
    }

    public function testStuntCoordRequiresFullRun(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Insp', 0]);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (4,?,?)', ['Stunt', 0]);
        (new Db())->q(
            $this->db,
            'UPDATE rehearsal SET cues=1,insp=3,stunt=1,full_run=0,stunt_coord=4 WHERE id=1',
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 2],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $people = array_map(intval(...), array_column((new DispositionHelpers())->nummern($this->db, $rehearsal), 0));

        $this->assertContains(3, $people);
        $this->assertNotContains(4, $people);
    }

    public function testTechnikDedupesIdenticalInspAndStuntCoord(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Beide', 0]);
        (new Db())->q(
            $this->db,
            'UPDATE rehearsal SET cues=1,insp=3,stunt=1,full_run=1,stunt_coord=3 WHERE id=1',
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 2],
        );
        $rehearsal = (new Db())->one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [1]);
        $this->assertNotNull($rehearsal);

        $techRows = array_values(array_filter(
            (new DispositionHelpers())->nummern($this->db, $rehearsal),
            static fn(array $row): bool => (int) $row[0] === 3,
        ));

        $this->assertCount(1, $techRows);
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
