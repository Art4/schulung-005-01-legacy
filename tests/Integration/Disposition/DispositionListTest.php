<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\Disposition\DispositionList;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(DispositionList::class)]
final class DispositionListTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-list-');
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
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testLoadEmptyDayHasNoRows(): void
    {
        $data = (new DispositionList())->load($this->db, '2026-11-16', 0);

        $this->assertSame([], $data['rows']);
        $this->assertNull($data['row']);
        $this->assertSame([], $data['slots']);
        $this->assertSame([], $data['warn']);
        $this->assertSame([], $data['auxiliaries']);
        $this->assertSame([], $data['ensemble']);
        $this->assertFalse($data['published']);
        $this->assertCount(1, $data['rooms']);
        $this->assertCount(1, $data['prod']);
    }

    public function testLoadIncludesRehearsalOnDay(): void
    {
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Listen-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $data = (new DispositionList())->load($this->db, '2026-11-16', 1);

        $this->assertCount(1, $data['rows']);
        $this->assertSame('Listen-Probe', $data['rows'][0]['title']);
        $this->assertSame('Listen-Probe', $data['row']['title'] ?? null);
        $this->assertSame('Probe 1', $data['rows'][0]['room_name']);
    }

    public function testLoadIncludesAuxiliariesAndEnsemble(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Maske', 0]);
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        (new Db())->q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [3, '2026-11-16', '09:00', '09:30', 'Maske'],
        );

        $data = (new DispositionList())->load($this->db, '2026-11-16', 0);

        $this->assertCount(1, $data['auxiliaries']);
        $this->assertSame('Maske', $data['auxiliaries'][0]['name']);
        $this->assertSame('Maske', $data['auxiliaries'][0]['kind']);
        $this->assertSame(['Akteur'], $data['ensemble']);
    }

    public function testPublicationAndTroupeNamesMatchViewFormula(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        (new Db())->q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Listen-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,troupe) VALUES (1,?,1)', ['1']);

        $data = (new DispositionList())->load($this->db, '2026-11-16', 1);
        $this->assertFalse($data['published']);
        $this->assertCount(1, $data['slots']);
        $slot = $data['slots'][0];
        $this->assertSame(1, (int) $slot['troupe']);
        $this->assertSame(['Akteur'], $slot['member_names']);

        (new Db())->q($this->db, 'INSERT INTO publication VALUES (?)', ['2026-11-16']);
        $dataPublished = (new DispositionList())->load($this->db, '2026-11-16', 1);
        $this->assertTrue($dataPublished['published']);
        $this->assertSame(['Akteur'], $dataPublished['slots'][0]['member_names']);
    }

    public function testPersonSlotHasEmptyMemberNames(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Solo', 0]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Solo-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,?)', ['1', 2]);

        $data = (new DispositionList())->load($this->db, '2026-11-16', 1);

        $this->assertCount(1, $data['slots']);
        $this->assertSame([], $data['slots'][0]['member_names']);
    }

    public function testLoadScopesRolesToSelectedProductionAndHoldsToDay(): void
    {
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (2,?,?)', ['Faust', 'de']);
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Hamlet','',NULL,NULL), (2,2,'Faust','',NULL,NULL)");
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?), (3,?,?)', [
            'Gast A', 1, 'Gast B', 1,
        ]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES
            (1,?,?,?,?,?,?,'B','L'), (2,?,?,?,?,?,?,'B','L'), (3,?,?,?,?,?,?,'B','L')",
            [
                'Listen-Probe', 1, '2026-11-16', '10:00', '11:00', 1,
                'Andere Produktion', 2, '2026-11-16', '12:00', '13:00', 1,
                'Anderer Tag', 1, '2026-11-17', '10:00', '11:00', 1,
            ],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1), (1,?,1)', ['1', '2']);
        (new Db())->q(
            $this->db,
            'INSERT INTO guest_hold(rehearsal,person,a,b) VALUES (1,2,100,200), (3,3,300,400)',
        );

        $data = (new DispositionList())->load($this->db, '2026-11-16', 1);

        $this->assertCount(1, $data['roles']);
        $this->assertSame('Hamlet', $data['roles'][0]['name']);
        $this->assertCount(1, $data['holds']);
        $this->assertSame(2, (int) $data['holds'][0]['person']);
        $this->assertSame('Listen-Probe', $data['holds'][0]['title']);
        $this->assertCount(2, $data['slots']);
        $this->assertSame(['1', '2'], array_column($data['slots'], 'scene'));
    }
}
