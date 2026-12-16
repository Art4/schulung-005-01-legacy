<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\Disposition\DispositionPausen;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(DispositionPausen::class)]
final class DispositionPausenTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-pausen-');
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
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testPausenOnQuietDayReturnsEmpty(): void
    {
        $this->assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }

    public function testWarnsWhenGapBetweenRoleBlocksUnderThirtyMinutes(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '11:15', '12:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);

        $warn = (new DispositionPausen())->pausen($this->db, '2026-11-16');

        $this->assertNotSame([], $warn);
        $this->assertStringContainsString('Akteur', $warn[0]);
        $this->assertStringContainsString('keine durchgehende Pause von 30 Minuten', $warn[0]);
    }

    public function testMaskWindowAndAuxiliaryWidenPause(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,20)', ['de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role,costume,recorded) VALUES (1,?,?,0,0)', ['1', 1]);
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '11:10', '11:30', 'Maske'],
        );

        $warn = (new DispositionPausen())->pausen($this->db, '2026-11-16');

        $this->assertSame([], $warn);
    }

    public function testSkipsWindowsOutsideDayBoundary(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Vortag', 1, '2026-11-15', '22:00', '23:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);

        $this->assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }
}
