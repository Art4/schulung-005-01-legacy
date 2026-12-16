<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use BrettBoard;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;

#[Medium]
#[CoversClass(BrettBoard::class)]
final class BrettBoardTest extends TestCase
{
    private string $dbPath;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/view.php';
        require_once dirname(__DIR__, 3) . '/src/BrettBoard.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-brett-');
        self::assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/src/schema.sql');
        self::assertNotFalse($schema);

        $db = new PDO('sqlite:' . $this->dbPath);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('PRAGMA foreign_keys=ON');
        $db->exec($schema);
        $db->exec("INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,'Probe 1',1,0,1,0)");
        $db->exec("INSERT INTO production(id,name,language) VALUES (1,'Hamlet','de')");
        $db->exec("INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,'Brett-Probe',1,'2026-11-16','10:00','11:00',1,'B','L')");
    }

    protected function tearDown(): void
    {
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testLoadUnpublishedDayMarksPreview(): void
    {
        $board = (new BrettBoard())->load($this->dbPath, '2026-11-16');

        self::assertFalse($board['published']);
        self::assertCount(1, $board['rows']);
        self::assertSame('Bestätigt', $board['rows'][0]['state']);
        self::assertSame('Brett-Probe', $board['rows'][0]['title']);
    }

    public function testLoadPublishedDayMarksNachtragNeu(): void
    {
        $db = new PDO('sqlite:' . $this->dbPath);
        $db->exec("INSERT INTO publication VALUES ('2026-11-16')");

        $board = (new BrettBoard())->load($this->dbPath, '2026-11-16');

        self::assertNotFalse($board['published']);
        self::assertSame('Nachtrag · Neu', $board['rows'][0]['state']);
    }

    public function testLoadPublishedCancelledMarksNachtragAbgesagt(): void
    {
        $db = new PDO('sqlite:' . $this->dbPath);
        $db->exec("INSERT INTO publication VALUES ('2026-11-16')");
        $db->exec("INSERT INTO published VALUES ('2026-11-16',1,'10:00','11:00',1,'B')");
        $db->exec("UPDATE rehearsal SET status='X' WHERE id=1");

        $board = (new BrettBoard())->load($this->dbPath, '2026-11-16');

        self::assertSame('Nachtrag · Abgesagt', $board['rows'][0]['state']);
    }

    public function testLoadPublishedChangedMarksNachtragGeaendert(): void
    {
        $db = new PDO('sqlite:' . $this->dbPath);
        $db->exec("INSERT INTO publication VALUES ('2026-11-16')");
        $db->exec("INSERT INTO published VALUES ('2026-11-16',1,'10:00','11:00',1,'B')");
        $db->exec("UPDATE rehearsal SET start='10:30' WHERE id=1");

        $board = (new BrettBoard())->load($this->dbPath, '2026-11-16');

        self::assertSame('Nachtrag · Geändert', $board['rows'][0]['state']);
    }

    public function testLoadIncludesBestellungNames(): void
    {
        $db = new PDO('sqlite:' . $this->dbPath);
        $db->exec("INSERT INTO person(id,name,guest) VALUES (2,'Akteur',0)");
        $db->exec("INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Hamlet','',2,NULL)");
        $db->exec("INSERT INTO slot(rehearsal,scene,role,recorded) VALUES (1,'1',1,0)");

        $board = (new BrettBoard())->load($this->dbPath, '2026-11-16');

        self::assertSame('Akteur', $board['rows'][0]['names']);
    }
}
