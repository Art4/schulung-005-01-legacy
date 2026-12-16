<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use DispositionHelpers;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;

#[Medium]
#[CoversClass(DispositionHelpers::class)]
final class DispositionHelpersTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-helpers-');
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
        self::assertSame((new DispositionHelpers())->band($rehearsal)[0], $slots[0][1]);
        self::assertSame((new DispositionHelpers())->band($rehearsal)[1], $slots[0][2]);
        self::assertSame('R', $slots[0][6]);
    }

    public function testPausenOnQuietDayReturnsEmpty(): void
    {
        self::assertSame([], (new DispositionHelpers())->pausen($this->db, '2026-11-16'));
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

        self::assertSame($helpers->nummern($this->db, $rehearsal), nummern($this->db, $rehearsal));
        self::assertSame($helpers->pausen($this->db, '2026-11-16'), pausen($this->db, '2026-11-16'));
        self::assertSame($helpers->band($rehearsal), band($rehearsal));
        self::assertSame($helpers->np($rehearsal, ['studio' => 0]), np($rehearsal, ['studio' => 0]));
    }
}
