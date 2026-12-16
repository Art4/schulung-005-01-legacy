<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use DispositionWahl;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;

#[Medium]
#[CoversClass(DispositionWahl::class)]
final class DispositionWahlTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/DispositionWahl.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-wahl-');
        self::assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/src/schema.sql');
        self::assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testEmptyStringReturnsNull(): void
    {
        self::assertNull((new DispositionWahl())->wahl($this->db, 'person', ''));
    }

    public function testKnownIdReturnsInt(): void
    {
        self::assertSame(2, (new DispositionWahl())->wahl($this->db, 'person', '2'));
    }

    public function testMissingIdThrows(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Auswahl nicht gefunden.');
        (new DispositionWahl())->wahl($this->db, 'person', '99');
    }
}
