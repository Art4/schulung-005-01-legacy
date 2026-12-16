<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use RaumplanController;
use RaumplanService;
use ReflectionProperty;
use Theater\Http\Request;
use Theater\Http\Response;

#[Medium]
#[CoversClass(RaumplanController::class)]
final class RaumplanControllerTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    private RaumplanController $controller;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/view.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';
        require_once dirname(__DIR__, 3) . '/src/modern.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-raum-ctl-');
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

        $this->controller = new RaumplanController(new RaumplanService($this->db));
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testInvokeRendersSameDayRow(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Tag-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        $response = ($this->controller)(new Request('/raumplan', 'GET', ['day' => '2026-11-16'], []));

        self::assertSame(200, $this->statusOf($response));
        $body = $this->bodyOf($response);
        self::assertStringContainsString('Raumplan', $body);
        self::assertStringContainsString('Tag-Probe', $body);
        self::assertStringContainsString('10:00', $body);
        self::assertStringNotContainsString('seit ', $body);
    }

    public function testInvokeRendersOvernightAsPreviousDay(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Nacht-Probe', 1, '2026-11-15', '23:00', '01:00', 1],
        );

        $response = ($this->controller)(new Request('/raumplan', 'GET', ['day' => '2026-11-16'], []));

        $body = $this->bodyOf($response);
        self::assertStringContainsString('Nacht-Probe', $body);
        self::assertStringContainsString('seit 23:00 am Vortag', $body);
    }

    private function statusOf(Response $response): int
    {
        $status = new ReflectionProperty(Response::class, 'status');

        return $status->getValue($response);
    }

    private function bodyOf(Response $response): string
    {
        $body = new ReflectionProperty(Response::class, 'body');

        return $body->getValue($response);
    }
}
