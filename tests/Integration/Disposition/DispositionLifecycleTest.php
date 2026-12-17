<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\Disposition\DispositionKalender;
use Theater\Disposition\DispositionLifecycle;
use Theater\Disposition\DispositionLookups;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(DispositionLifecycle::class)]
final class DispositionLifecycleTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-life-cls-');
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
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Life-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testFreigabeWritesJournalNote(): void
    {
        $r = (new DispositionLookups())->termin($this->db, 1);
        (new DispositionLifecycle())->freigabe($this->db, $r, 'Modul-Notiz');
        $row = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);

        $this->assertSame('Modul-Notiz', $row['note']);
    }

    public function testRausSetsStatusXAndJournal(): void
    {
        $r = (new DispositionLookups())->termin($this->db, 1);
        (new DispositionLifecycle())->raus($this->db, $r, 'Modul-Absage');
        $row = (new DispositionLookups())->termin($this->db, 1);
        $this->assertSame('X', $row['status']);
        $this->assertSame('Modul-Absage', (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1])['note']);
    }

    public function testRausCreatesGuestHoldForConfirmedGuest(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Gast', 1]);
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 3],
        );
        $r = (new DispositionLookups())->termin($this->db, 1);

        (new DispositionLifecycle())->raus($this->db, $r, 'Gast-Absage');

        $hold = (new Db())->one($this->db, 'SELECT person,release FROM guest_hold WHERE rehearsal=?', [1]);
        $this->assertNotNull($hold);
        $this->assertSame(3, (int) $hold['person']);
        $this->assertNull($hold['release']);
    }

    public function testRausSkipsGuestHoldWhenNotConfirmed(): void
    {
        (new Db())->q($this->db, "UPDATE rehearsal SET status='V' WHERE id=1");
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Gast', 1]);
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 3],
        );
        $r = (new DispositionLookups())->termin($this->db, 1);

        (new DispositionLifecycle())->raus($this->db, $r, 'Vormerk-Absage');

        $this->assertNull((new Db())->one($this->db, 'SELECT 1 AS ok FROM guest_hold WHERE rehearsal=?', [1]));
        $this->assertSame('X', (new DispositionLookups())->termin($this->db, 1)['status']);
    }

    public function testRausFreezesCoverAndRolesForActiveCast(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Hamlet','',2,NULL)");
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);
        $r = (new DispositionLookups())->termin($this->db, 1);

        (new DispositionLifecycle())->raus($this->db, $r, 'Freeze-Absage');

        $cover = (new Db())->one($this->db, 'SELECT person FROM cover WHERE rehearsal=? AND role=?', [1, 1]);
        $this->assertNotNull($cover);
        $this->assertSame(2, (int) $cover['person']);
        $this->assertNotNull((new Db())->one($this->db, 'SELECT 1 FROM frozen_role WHERE rehearsal=? AND role=?', [1, 1]));
    }

    public function testRausGuestHoldStoresExactNummernBand(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Gast', 1]);
        (new Db())->q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 3],
        );
        $r = (new DispositionLookups())->termin($this->db, 1);
        $band = (new DispositionKalender())->band($r);

        (new DispositionLifecycle())->raus($this->db, $r, 'Band-Absage');

        $hold = (new Db())->one($this->db, 'SELECT person,a,b,release FROM guest_hold WHERE rehearsal=?', [1]);
        $this->assertNotNull($hold);
        $this->assertSame(3, (int) $hold['person']);
        $this->assertSame($band[0], (int) $hold['a']);
        $this->assertSame($band[1], (int) $hold['b']);
        $this->assertNull($hold['release']);
    }
}
