<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use Theater\Disposition\DispositionSupport;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(DispositionSupport::class)]
final class DispositionSupportTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-sup-');
        self::assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        self::assertNotFalse($schema);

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

    public function testKalenderAndZeitraum(): void
    {
        $support = new DispositionSupport();
        self::assertSame('2026-11-16', $support->kalender('2026-11-16'));
        self::assertSame('2026-11-16', $support->kalender('x'));

        $this->expectException(DispoFehler::class);
        $support->zeitraum('2026-11-16', '10:00', '10:00');
    }

    public function testLookups(): void
    {
        $support = new DispositionSupport();
        $r = $support->termin($this->db, 1);
        self::assertSame(1, (int) $r['id']);
        self::assertSame($support->sprache($this->db, $r), $support->sprache($this->db, $r));
        self::assertNotSame('', (string) $support->personName($this->db, 2));
        self::assertNotNull($support->raum($this->db, 1));
        self::assertGreaterThan(0, $support->z('2026-11-16', '10:00'));
        self::assertTrue($support->datum('2026-11-16'));
    }

    public function testBandAndSchnitt(): void
    {
        $support = new DispositionSupport();
        $rehearsal = [
            'day' => '2026-11-16',
            'start' => '10:00',
            'end' => '11:00',
        ];
        $band = $support->band($rehearsal);
        self::assertCount(2, $band);
        self::assertTrue($support->schnitt(10, 20, 15, 25));
        self::assertFalse($support->schnitt(10, 15, 15, 20));
    }

    public function testHatSprachfreigabeReadsQual(): void
    {
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag) VALUES (1,1,'Hamlet','')");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0)', ['de']);

        $support = new DispositionSupport();
        self::assertTrue($support->hatSprachfreigabe($this->db, 2, 1, 'de'));
        self::assertFalse($support->hatSprachfreigabe($this->db, 2, 1, 'en'));
        self::assertFalse($support->hatSprachfreigabe($this->db, 2, 99, 'de'));
    }

    public function testTerminMissingThrows(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Probe nicht gefunden.');
        (new DispositionSupport())->termin($this->db, 99);
    }

    public function testSprachePrefersRehearsalLanguage(): void
    {
        $r = (new DispositionSupport())->termin($this->db, 1);
        $r['language'] = 'en';
        self::assertSame('en', (new DispositionSupport())->sprache($this->db, $r));
    }
}
