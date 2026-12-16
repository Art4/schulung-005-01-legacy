<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Http\AenderungsService;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(AenderungsService::class)]
final class AenderungsServiceTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    private AenderungsService $service;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-aend-svc-');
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
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Journal-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $this->service = new AenderungsService($this->db);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testLetzteAenderungenEmpty(): void
    {
        $this->assertSame([], $this->service->letzteAenderungen());
    }

    public function testLetzteAenderungenReturnsJournalNewestFirst(): void
    {
        (new Db())->q($this->db, 'INSERT INTO journal(rehearsal,stamp,note) VALUES (1,?,?)', ['2026-11-16 10:00:00', 'Erste']);
        (new Db())->q($this->db, 'INSERT INTO journal(rehearsal,stamp,note) VALUES (1,?,?)', ['2026-11-16 11:00:00', 'Zweite']);

        $rows = $this->service->letzteAenderungen();

        $this->assertCount(2, $rows);
        $this->assertSame('Zweite', $rows[0]['note']);
        $this->assertSame('Journal-Probe', $rows[0]['title']);
        $this->assertSame('Erste', $rows[1]['note']);
    }
}
