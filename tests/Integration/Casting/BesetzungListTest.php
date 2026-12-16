<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Casting;

use BesetzungList;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;

#[Medium]
#[CoversClass(BesetzungList::class)]
final class BesetzungListTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';
        require_once dirname(__DIR__, 3) . '/src/BesetzungList.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-besetzung-');
        self::assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/src/schema.sql');
        self::assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 1, 0,
        ]);
        q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?), (3,?,?)', [
            'Akteur', 0, 'Cover', 0,
        ]);
        q($this->db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Hamlet','',2,NULL)");
        q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0), (1,3,?,0)', ['de', 'de']);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testLoadEmptyDayHasStammrollenAndNoProbe(): void
    {
        $data = (new BesetzungList())->load($this->db, '2026-11-16', 0);

        self::assertNull($data['probe']);
        self::assertNull($data['probeLanguage']);
        self::assertSame([], $data['abdeckungen']);
        self::assertSame([], $data['dayProbes']);
        self::assertCount(1, $data['roles']);
        self::assertSame('Hamlet', $data['roles'][0]['name']);
        self::assertSame('Akteur', $data['roles'][0]['erst']);
    }

    public function testLoadIncludesProbeAbdeckungenAndDayProbes(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Besetzungs-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);
        q($this->db, 'INSERT INTO cover(rehearsal,role,person) VALUES (1,1,3)');

        $data = (new BesetzungList())->load($this->db, '2026-11-16', 1);

        self::assertSame('Besetzungs-Probe', $data['probe']['title'] ?? null);
        self::assertCount(1, $data['abdeckungen']);
        self::assertSame(1, (int) $data['abdeckungen'][0]['id']);
        self::assertSame(3, (int) $data['abdeckungen'][0]['cover']);
        self::assertCount(2, $data['abdeckungen'][0]['candidates']);
        self::assertCount(1, $data['dayProbes']);
        self::assertSame('Besetzungs-Probe', $data['dayProbes'][0]['title']);
        self::assertSame('de', $data['probeLanguage']);
    }
}
