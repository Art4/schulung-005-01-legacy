<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Casting;

use Theater\Casting\BesetzungList;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(BesetzungList::class)]
final class BesetzungListTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-besetzung-');
        $this->assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        $this->assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 1, 0,
        ]);
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?), (3,?,?)', [
            'Akteur', 0, 'Cover', 0,
        ]);
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Hamlet','',2,NULL)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0), (1,3,?,0)', ['de', 'de']);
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

        $this->assertNull($data['probe']);
        $this->assertNull($data['probeLanguage']);
        $this->assertSame([], $data['abdeckungen']);
        $this->assertSame([], $data['dayProbes']);
        $this->assertCount(1, $data['roles']);
        $this->assertSame('Hamlet', $data['roles'][0]['name']);
        $this->assertSame('Akteur', $data['roles'][0]['erst']);
    }

    public function testLoadIncludesProbeAbdeckungenAndDayProbes(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Besetzungs-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);
        (new Db())->q($this->db, 'INSERT INTO cover(rehearsal,role,person) VALUES (1,1,3)');

        $data = (new BesetzungList())->load($this->db, '2026-11-16', 1);

        $this->assertSame('Besetzungs-Probe', $data['probe']['title'] ?? null);
        $this->assertCount(1, $data['abdeckungen']);
        $this->assertSame(1, (int) $data['abdeckungen'][0]['id']);
        $this->assertSame(3, (int) $data['abdeckungen'][0]['cover']);
        $this->assertCount(2, $data['abdeckungen'][0]['candidates']);
        $this->assertCount(1, $data['dayProbes']);
        $this->assertSame('Besetzungs-Probe', $data['dayProbes'][0]['title']);
        $this->assertSame('de', $data['probeLanguage']);
    }

    public function testLoadKeepsEveryAbdeckungAndDayProbe(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (2,1,'Ophelia','',3,NULL)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (2,3,?,0)', ['de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES
            (1,?,?,?,?,?,?,'B','L'), (2,?,?,?,?,?,?,'B','L')",
            [
                'Probe A', 1, '2026-11-16', '10:00', '11:00', 1,
                'Probe B', 1, '2026-11-16', '12:00', '13:00', 1,
            ],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1), (1,?,2), (2,?,1)', ['1', '1', '1']);
        (new Db())->q($this->db, 'INSERT INTO cover(rehearsal,role,person) VALUES (1,1,3), (1,2,2)');

        $data = (new BesetzungList())->load($this->db, '2026-11-16', 1);

        $this->assertCount(2, $data['abdeckungen']);
        $names = array_column($data['abdeckungen'], 'name');
        sort($names);
        $this->assertSame(['Hamlet', 'Ophelia'], $names);
        $this->assertCount(2, $data['dayProbes']);
        $titles = array_column($data['dayProbes'], 'title');
        $this->assertSame(['Probe A', 'Probe B'], $titles);
    }
}
