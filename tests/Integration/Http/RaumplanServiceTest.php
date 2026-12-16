<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use RaumplanService;

#[Medium]
#[CoversClass(RaumplanService::class)]
final class RaumplanServiceTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    private RaumplanService $service;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/modern.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-raum-svc-');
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

        $this->service = new RaumplanService($this->db);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testBelegungAmReturnsSameDayConfirmed(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Tag-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $rows = $this->service->belegungAm('2026-11-16');

        self::assertCount(1, $rows);
        self::assertSame('Tag-Probe', $rows[0]['title']);
        self::assertSame('Probe 1', $rows[0]['room']);
        self::assertSame('2026-11-16', $rows[0]['day']);
    }

    public function testBelegungAmIncludesOvernightFromPreviousDay(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Nacht-Probe', 1, '2026-11-15', '23:00', '01:00', 1],
        );

        $rows = $this->service->belegungAm('2026-11-16');

        self::assertCount(1, $rows);
        self::assertSame('Nacht-Probe', $rows[0]['title']);
        self::assertSame('2026-11-15', $rows[0]['day']);
    }

    public function testBelegungAmIgnoresUnconfirmed(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Entwurf', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        self::assertSame([], $this->service->belegungAm('2026-11-16'));
    }
}
