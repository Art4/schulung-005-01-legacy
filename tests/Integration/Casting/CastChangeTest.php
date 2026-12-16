<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Casting;

use Theater\DispoFehler;
use Theater\Http\BesetzungController;
use Theater\Casting\CastChange;
use Theater\Casting\MiniOrm;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use Theater\Persistence\Db;


#[Medium]
#[CoversClass(CastChange::class)]
final class CastChangeTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    private BesetzungController $controller;

    protected function setUp(): void
    {
$this->dbPath = tempnam(sys_get_temp_dir(), 'theater-cast-');
        self::assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        self::assertNotFalse($schema);

        $this->db = new PDO('sqlite:' . $this->dbPath);
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->db->exec('PRAGMA foreign_keys=ON');
        $this->db->exec($schema);

        (new Db())->q($this->db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 1, 0,
        ]);
        (new Db())->q($this->db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Bond', 'de']);
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?), (3,?,?), (4,?,?)', [
            'Akteur A', 0, 'Akteur B', 0, 'Cover', 0,
        ]);
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Bond','B',2,NULL)");
        (new Db())->q($this->db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (2,1,'Vampir','V',NULL,3)");
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,4,?,0)', ['de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);

        $this->controller = new BesetzungController($this->db);
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testAbdeckungWithLanguageQualSetsCover(): void
    {
        $id = (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'abdeckung',
            'role' => '1',
            'id' => '1',
            'person' => '4',
            'day' => '2026-11-16',
        ]);

        self::assertSame(1, $id);
        $cover = (new Db())->one($this->db, 'SELECT * FROM cover WHERE rehearsal=? AND role=?', [1, 1]);
        self::assertNotNull($cover);
        self::assertSame(4, (int) $cover['person']);
        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1]);
        self::assertSame('Einzelabdeckung geändert', $note['note']);
    }

    public function testAbdeckungWithEmptyPersonClearsCover(): void
    {
        (new Db())->q($this->db, 'INSERT INTO cover(rehearsal,role,person) VALUES (1,1,4)');

        $id = (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'abdeckung',
            'role' => '1',
            'id' => '1',
            'person' => '',
            'day' => '2026-11-16',
        ]);

        self::assertSame(1, $id);
        self::assertNull((new Db())->one($this->db, 'SELECT * FROM cover WHERE rehearsal=? AND role=?', [1, 1]));
    }

    public function testBondAndVampireCannotBothBeActive(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('James Bond und der Vampir dürfen in dieser Produktion nicht gleichzeitig aktiv besetzt sein.');

        // Bond already active; promoting Vampir's alternate makes both active → conflict.
        (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'uebernehmen',
            'role' => '2',
            'day' => '2026-11-20',
            'person' => '',
        ]);
    }

    public function testControllerDelegateMatchesCastChange(): void
    {
        $id = $this->controller->wechselAction([
            'op' => 'abdeckung',
            'role' => '1',
            'id' => '1',
            'person' => '4',
            'day' => '2026-11-16',
        ]);
        self::assertSame(1, $id);
        $cover = (new Db())->one($this->db, 'SELECT person FROM cover WHERE rehearsal=? AND role=?', [1, 1]);
        self::assertSame(4, (int) $cover['person']);
    }

    public function testAufhebenClearsActiveAndKeepsAlternate(): void
    {
        (new Db())->q($this->db, 'UPDATE role SET alternate=? WHERE id=1', [4]);

        (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'aufheben',
            'role' => '1',
            'day' => '2026-11-20',
            'person' => '',
        ]);

        $role = (new Db())->one($this->db, 'SELECT active,alternate FROM role WHERE id=?', [1]);
        self::assertNull($role['active']);
        self::assertSame(4, (int) $role['alternate']);
    }

    public function testMiniOrmLoadsAndSavesRolle(): void
    {
        $orm = new MiniOrm($this->db);
        $rolle = $orm->rolle(1);
        self::assertSame(1, (int) $rolle->id);
        self::assertSame('Bond', $rolle->name);
        self::assertSame(2, (int) $rolle->active);

        $rolle->alternate = 4;
        $orm->save($rolle);
        $row = (new Db())->one($this->db, 'SELECT active,alternate FROM role WHERE id=?', [1]);
        self::assertSame(2, (int) $row['active']);
        self::assertSame(4, (int) $row['alternate']);
    }

    public function testAbdeckungRoleNotOnPlanThrows(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Die Rolle steht in dieser Probe nicht auf dem Plan.');

        (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'abdeckung',
            'role' => '2',
            'id' => '1',
            'person' => '3',
            'day' => '2026-11-16',
        ]);
    }

    public function testAbdeckungWithoutSprachfreigabeThrows(): void
    {
        (new Db())->q($this->db, 'INSERT INTO person(id,name,guest) VALUES (5,?,?)', ['OhneQual', 0]);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für diese Rolle fehlt die Sprachfreigabe.');

        (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'abdeckung',
            'role' => '1',
            'id' => '1',
            'person' => '5',
            'day' => '2026-11-16',
        ]);
    }

    public function testUebernehmenWithoutAlternateThrows(): void
    {
        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für diese Rolle gibt es keine Zweitbesetzung.');

        (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'uebernehmen',
            'role' => '1',
            'day' => '2026-11-20',
            'person' => '',
        ]);
    }

    public function testAufhebenWithoutAlternateKeepsPreviousAsAlternate(): void
    {
        (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'aufheben',
            'role' => '1',
            'day' => '2026-11-20',
            'person' => '',
        ]);

        $role = (new Db())->one($this->db, 'SELECT active,alternate FROM role WHERE id=?', [1]);
        self::assertNull($role['active']);
        self::assertSame(2, (int) $role['alternate']);
    }

    public function testAufhebenWithNullActiveFreezesPastRoles(): void
    {
        (new Db())->q($this->db, 'UPDATE role SET active=NULL,alternate=NULL WHERE id=1');
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (2,?,?,?,?,?,?,'V','L')",
            ['Alt', 1, '2026-11-10', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (2,?,1)', ['1']);

        (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'aufheben',
            'role' => '1',
            'day' => '2026-11-16',
            'person' => '',
        ]);

        self::assertNotNull((new Db())->one($this->db, 'SELECT 1 FROM frozen_role WHERE rehearsal=? AND role=?', [2, 1]));
    }

    public function testStammbesetzungUpdatesFutureProben(): void
    {
        (new Db())->q($this->db, 'UPDATE role SET active=NULL,alternate=4 WHERE id=1');
        (new Db())->q($this->db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0)', ['de']);
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (3,?,?,?,?,?,?,'V','L')",
            ['Zukunft', 1, '2026-11-25', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (3,?,1)', ['1']);

        (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'uebernehmen',
            'role' => '1',
            'day' => '2026-11-20',
            'person' => '',
        ]);

        $role = (new Db())->one($this->db, 'SELECT active,alternate FROM role WHERE id=?', [1]);
        self::assertSame(4, (int) $role['active']);
        $note = (new Db())->one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [3]);
        self::assertSame('Stammbesetzung geändert', $note['note']);
    }

    public function testStammbesetzungFutureOhneSprachfreigabeThrows(): void
    {
        (new Db())->q($this->db, 'UPDATE role SET active=NULL,alternate=3 WHERE id=1');
        (new Db())->q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (4,?,?,?,?,?,?,'V','L')",
            ['ZukunftOhne', 1, '2026-11-25', '10:00', '11:00', 1],
        );
        (new Db())->q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (4,?,1)', ['1']);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Sprachfreigabe fehlt für „ZukunftOhne“.');

        (new CastChange())->apply($this->db, $this->controller->orm, [
            'op' => 'uebernehmen',
            'role' => '1',
            'day' => '2026-11-20',
            'person' => '',
        ]);
    }
}
