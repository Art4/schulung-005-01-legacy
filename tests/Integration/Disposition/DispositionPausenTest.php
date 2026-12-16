<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use DispositionPausen;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;

#[Medium]
#[CoversClass(DispositionPausen::class)]
final class DispositionPausenTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';
        require_once dirname(__DIR__, 3) . '/src/DispositionPausen.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-pausen-');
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
        self::assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }

    public function testWrapperMatchesModule(): void
    {
        self::assertSame(
            (new DispositionPausen())->pausen($this->db, '2026-11-16'),
            pausen($this->db, '2026-11-16'),
        );
    }

    public function testWarnsWhenGapBetweenRoleBlocksUnderThirtyMinutes(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '11:15', '12:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);
        q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);

        $warn = (new DispositionPausen())->pausen($this->db, '2026-11-16');

        self::assertNotSame([], $warn);
        self::assertStringContainsString('Akteur', $warn[0]);
        self::assertStringContainsString('keine durchgehende Pause von 30 Minuten', $warn[0]);
    }

    public function testMaskWindowAndAuxiliaryWidenPause(): void
    {
        q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
        q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,20)', ['de']);
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Früh', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Spät', 1, '2026-11-16', '12:00', '13:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,role,costume,recorded) VALUES (1,?,?,0,0)', ['1', 1]);
        q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (2,?,?,0,0)', ['1', 2]);
        q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [2, '2026-11-16', '11:10', '11:30', 'Maske'],
        );

        $warn = (new DispositionPausen())->pausen($this->db, '2026-11-16');

        self::assertSame([], $warn);
    }

    public function testSkipsWindowsOutsideDayBoundary(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Vortag', 1, '2026-11-15', '22:00', '23:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,person,costume,recorded) VALUES (1,?,?,0,0)', ['1', 2]);

        self::assertSame([], (new DispositionPausen())->pausen($this->db, '2026-11-16'));
    }
}
