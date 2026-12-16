<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use RehearsalTransition;

#[Medium]
#[CoversClass(RehearsalTransition::class)]
final class RehearsalTransitionTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';
        require_once dirname(__DIR__, 3) . '/src/RehearsalTransition.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-trans-');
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
        q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (2,?,?,?,?,?)', [
            'Probe 2', 2, 0, 0, 0,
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

    public function testBuildingGapBlocksTightBackToBack(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Erste', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'B','L')",
            ['Zweite', 1, '2026-11-16', '11:05', '12:00', 2],
        );
        q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (1,1,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );
        q(
            $this->db,
            'INSERT INTO slot(id,rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (2,2,?,?,?,?,?,?,?,?)',
            ['1', null, 2, null, null, null, 0, 0],
        );

        $rehearsal = one($this->db, 'SELECT * FROM rehearsal WHERE id=?', [2]);
        $other = one(
            $this->db,
            'SELECT t.*, x.building, x.public_passage, x.studio FROM rehearsal t JOIN room x ON x.id=t.room WHERE t.id=?',
            [1],
        );
        self::assertNotNull($rehearsal);
        self::assertNotNull($other);
        $r0 = raum($this->db, $rehearsal['room']);
        $xx = nummern($this->db, $rehearsal);
        $p = band($other);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Akteur kollidiert mit „Erste“.');

        (new RehearsalTransition())->assertPersonenUebergaenge(
            $this->db,
            $rehearsal,
            $r0,
            $xx,
            $other,
            $p,
        );
    }
}
