<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\Disposition\DispositionFreeze;
use Theater\Disposition\DispositionLookups;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(DispositionFreeze::class)]
final class DispositionFreezeTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-freeze-');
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
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Freeze-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, null, 1, null, null, 0, 0],
        );
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testFestschreibenWritesCalledAndFrozen(): void
    {
        $freeze = new DispositionFreeze();
        $this->assertFalse((bool) $freeze->gefroren($this->db, 1));

        $freeze->festschreiben($this->db, 1);

        $this->assertTrue((bool) $freeze->gefroren($this->db, 1));
        $called = (new Db())->q($this->db, 'SELECT person FROM called WHERE slot=?', [1])->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame([2], array_map(intval(...), $called));
    }

    public function testFestschreibenIsNoOpWhenAlreadyFrozen(): void
    {
        $freeze = new DispositionFreeze();
        $freeze->festschreiben($this->db, 1);
        (new Db())->q($this->db, 'DELETE FROM called WHERE slot=?', [1]);

        $freeze->festschreiben($this->db, 1);

        $called = (new Db())->q($this->db, 'SELECT person FROM called WHERE slot=?', [1])->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame([], $called);
        $this->assertTrue((bool) $freeze->gefroren($this->db, 1));
    }

    public function testBeiAushangFestschreibenWhenConfirmedAndPublished(): void
    {
        (new Db())->q($this->db, 'INSERT INTO publication VALUES (?)', ['2026-11-16']);
        $r = (new DispositionLookups())->termin($this->db, 1);

        (new DispositionFreeze())->beiAushangFestschreiben($this->db, $r);

        $this->assertTrue((bool) (new DispositionFreeze())->gefroren($this->db, 1));
        $called = (new Db())->q($this->db, 'SELECT person FROM called WHERE slot=?', [1])->fetchAll(PDO::FETCH_COLUMN);
        $this->assertSame([2], array_map(intval(...), $called));
    }

    public function testBeiAushangFestschreibenSkipsVormerkung(): void
    {
        (new Db())->q($this->db, 'INSERT INTO publication VALUES (?)', ['2026-11-16']);
        (new Db())->q($this->db, "UPDATE rehearsal SET status='V' WHERE id=1");
        $r = (new DispositionLookups())->termin($this->db, 1);

        (new DispositionFreeze())->beiAushangFestschreiben($this->db, $r);

        $this->assertFalse((bool) (new DispositionFreeze())->gefroren($this->db, 1));
    }

    public function testBeiAushangFestschreibenSkipsWithoutPublication(): void
    {
        $r = (new DispositionLookups())->termin($this->db, 1);

        (new DispositionFreeze())->beiAushangFestschreiben($this->db, $r);

        $this->assertFalse((bool) (new DispositionFreeze())->gefroren($this->db, 1));
    }
}
