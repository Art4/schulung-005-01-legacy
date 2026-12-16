<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use DispositionList;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;

#[Medium]
#[CoversClass(DispositionList::class)]
final class DispositionListTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';
        require_once dirname(__DIR__, 3) . '/src/DispositionList.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-list-');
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

        self::assertSame([], $data['rows']);
        self::assertNull($data['row']);
        self::assertSame([], $data['slots']);
        self::assertSame([], $data['warn']);
        self::assertSame([], $data['auxiliaries']);
        self::assertSame([], $data['ensemble']);
        self::assertFalse($data['published']);
        self::assertCount(1, $data['rooms']);
        self::assertCount(1, $data['prod']);
    }

    public function testLoadIncludesRehearsalOnDay(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Listen-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $data = (new DispositionList())->load($this->db, '2026-11-16', 1);

        self::assertCount(1, $data['rows']);
        self::assertSame('Listen-Probe', $data['rows'][0]['title']);
        self::assertSame('Listen-Probe', $data['row']['title'] ?? null);
        self::assertSame('Probe 1', $data['rows'][0]['room_name']);
    }

    public function testLoadIncludesAuxiliariesAndEnsemble(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (3,?,?)', ['Maske', 0]);
        q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [3, '2026-11-16', '09:00', '09:30', 'Maske'],
        );

        $data = (new DispositionList())->load($this->db, '2026-11-16', 0);

        self::assertCount(1, $data['auxiliaries']);
        self::assertSame('Maske', $data['auxiliaries'][0]['name']);
        self::assertSame('Maske', $data['auxiliaries'][0]['kind']);
        self::assertSame(['Akteur'], $data['ensemble']);
    }

    public function testPublicationAndTroupeNamesMatchViewFormula(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Listen-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,troupe) VALUES (1,?,1)', ['1']);

        $data = (new DispositionList())->load($this->db, '2026-11-16', 1);
        self::assertFalse($data['published']);
        self::assertCount(1, $data['slots']);
        $slot = $data['slots'][0];
        self::assertSame(1, (int) $slot['troupe']);
        self::assertSame(['Akteur'], $slot['member_names']);

        q($this->db, 'INSERT INTO publication VALUES (?)', ['2026-11-16']);
        $dataPublished = (new DispositionList())->load($this->db, '2026-11-16', 1);
        self::assertTrue($dataPublished['published']);
        self::assertSame(['Akteur'], $dataPublished['slots'][0]['member_names']);
    }

    public function testPersonSlotHasEmptyMemberNames(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Solo', 0]);
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Solo-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,?)', ['1', 2]);

        $data = (new DispositionList())->load($this->db, '2026-11-16', 1);

        self::assertCount(1, $data['slots']);
        self::assertSame([], $data['slots'][0]['member_names']);
    }
}
