<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use Theater\Disposition\DispositionLookups;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;

#[Medium]
#[CoversClass(DispositionLookups::class)]
final class DispositionLookupsTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-lookups-');
        $this->assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        $this->assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 0, 0,
        ]);
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind,language) VALUES (1,?,?,?,?,?,?,'B','L','')",
            ['Sup-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testLookups(): void
    {
        $lookups = new DispositionLookups();
        $r = $lookups->termin($this->db, 1);
        $this->assertSame(1, (int) $r['id']);
        $this->assertSame($lookups->sprache($this->db, $r), $lookups->sprache($this->db, $r));
        $this->assertNotSame('', (string) $lookups->personName($this->db, 2));
        $this->assertNotNull($lookups->raum($this->db, 1));
    }

    public function testHatSprachfreigabeReadsQual(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag) VALUES (1,1,'Hamlet','')");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0)', ['de']);

        $lookups = new DispositionLookups();
        $this->assertTrue($lookups->hatSprachfreigabe($this->db, 2, 1, 'de'));
        $this->assertFalse($lookups->hatSprachfreigabe($this->db, 2, 1, 'en'));
        $this->assertFalse($lookups->hatSprachfreigabe($this->db, 2, 99, 'de'));
    }

    public function testTerminMissingThrows(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Probe nicht gefunden.');
        (new DispositionLookups())->termin($this->db, 99);
    }

    public function testSprachePrefersRehearsalLanguage(): void
    {
        $r = (new DispositionLookups())->termin($this->db, 1);
        $r['language'] = 'en';
        $this->assertSame('en', (new DispositionLookups())->sprache($this->db, $r));
    }

    public function testSpracheFallsBackToProductionLanguage(): void
    {
        $r = (new DispositionLookups())->termin($this->db, 1);
        $this->assertSame('', (string) $r['language']);
        $this->assertSame('de', (new DispositionLookups())->sprache($this->db, $r));
    }
}
