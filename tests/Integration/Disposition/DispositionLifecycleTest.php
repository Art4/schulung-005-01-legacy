<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\Disposition\DispositionLifecycle;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;

#[Medium]
#[CoversClass(DispositionLifecycle::class)]
final class DispositionLifecycleTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/bootstrap/db.php';
        require_once dirname(__DIR__, 3) . '/src/bootstrap/dispo.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-life-cls-');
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
        q(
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

    public function testFreigabeMatchesWrapper(): void
    {
        $r = termin($this->db, 1);
        (new DispositionLifecycle())->freigabe($this->db, $r, 'Modul-Notiz');
        $viaClass = one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);

        freigabe($this->db, $r, 'Wrapper-Notiz');
        $viaWrapper = one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);

        self::assertSame('Modul-Notiz', $viaClass['note']);
        self::assertSame('Wrapper-Notiz', $viaWrapper['note']);
    }

    public function testRausMatchesWrapper(): void
    {
        $r = termin($this->db, 1);
        (new DispositionLifecycle())->raus($this->db, $r, 'Modul-Absage');
        $row = termin($this->db, 1);
        self::assertSame('X', $row['status']);
        self::assertSame('Modul-Absage', one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1])['note']);
    }

    public function testRausCreatesGuestHoldForConfirmedGuest(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Gast', 1]);
        q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 3],
        );
        $r = termin($this->db, 1);

        (new DispositionLifecycle())->raus($this->db, $r, 'Gast-Absage');

        $hold = one($this->db, 'SELECT person,release FROM guest_hold WHERE rehearsal=?', [1]);
        self::assertNotNull($hold);
        self::assertSame(3, (int) $hold['person']);
        self::assertNull($hold['release']);
    }

    public function testRausSkipsGuestHoldWhenNotConfirmed(): void
    {
        q($this->db, "UPDATE rehearsal SET status='V' WHERE id=1");
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Gast', 1]);
        q(
            $this->db,
            'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)',
            ['1', 3],
        );
        $r = termin($this->db, 1);

        (new DispositionLifecycle())->raus($this->db, $r, 'Vormerk-Absage');

        self::assertNull(one($this->db, 'SELECT 1 AS ok FROM guest_hold WHERE rehearsal=?', [1]));
        self::assertSame('X', termin($this->db, 1)['status']);
    }
}
