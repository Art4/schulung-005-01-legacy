<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use CastChange;
use DispositionLifecycle;
use DispositionList;
use MiniOrm;
use PDO;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;

/**
 * Pin for tickets 72–74: Sprachfreigabe call sites, Absage guest_hold path, Disposition view HTML.
 */
#[Medium]
#[CoversNothing]
final class Tickets72to74PinTest extends TestCase
{
    private string $dbPath;

    private PDO $db;

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/src/db.php';
        require_once dirname(__DIR__, 3) . '/src/view.php';
        require_once dirname(__DIR__, 3) . '/src/dispo.php';
        require_once dirname(__DIR__, 3) . '/src/RehearsalGuard.php';
        require_once dirname(__DIR__, 3) . '/src/CastRoleOrm.php';
        require_once dirname(__DIR__, 3) . '/src/CastChange.php';
        require_once dirname(__DIR__, 3) . '/src/DispositionList.php';

        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-72-74-');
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
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?), (3,?,?)', [
            'Akteur', 0, 'Gast', 1,
        ]);
        q($this->db, "INSERT INTO role(id,production,name,tag,active) VALUES (1,1,'Hamlet','',2)");
    }

    protected function tearDown(): void
    {
        $this->db = new PDO('sqlite::memory:');
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }

    public function testAbdeckungWithoutSprachfreigabeIsBlocked(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'V','L')",
            ['Cover-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);

        $this->expectException(DispoFehler::class);
        $this->expectExceptionMessage('Für diese Rolle fehlt die Sprachfreigabe.');

        (new CastChange())->apply($this->db, new MiniOrm($this->db), [
            'op' => 'abdeckung',
            'role' => '1',
            'id' => '1',
            'person' => '2',
            'day' => '2026-11-16',
        ]);
    }

    public function testRausOnConfirmedProbeWritesGuestHold(): void
    {
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Gast-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,person) VALUES (1,?,3)', ['1']);

        $r = termin($this->db, 1);
        (new DispositionLifecycle())->raus($this->db, $r, 'Probe abgesagt');

        $row = termin($this->db, 1);
        self::assertSame('X', $row['status']);
        $hold = one($this->db, 'SELECT * FROM guest_hold WHERE rehearsal=? AND person=?', [1, 3]);
        self::assertNotNull($hold);
        self::assertNull($hold['release']);
        self::assertSame('Probe abgesagt', one($this->db, 'SELECT note FROM journal WHERE rehearsal=? ORDER BY id DESC', [1])['note']);
    }

    public function testDispoViewHtmlSnapshotMatchesFixture(): void
    {
        q($this->db, 'INSERT INTO person(id,name,guest) VALUES (4,?,?)', ['Insp', 0]);
        q(
            $this->db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Listen-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );
        q($this->db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);
        q($this->db, 'INSERT INTO member VALUES (1,?)', [2]);
        q(
            $this->db,
            'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)',
            [4, '2026-11-16', '09:00', '09:30', 'Maske'],
        );
        $fenster = band(['day' => '2026-11-16', 'start' => '10:00', 'end' => '11:00']);
        q(
            $this->db,
            'INSERT INTO guest_hold(rehearsal,person,a,b) VALUES (1,3,?,?)',
            [$fenster[0], $fenster[1]],
        );

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start(['use_strict_mode' => 1]);
        }
        $_SESSION['token'] = 'pin-token-72-74';

        $day = '2026-11-16';
        $meldung = 'Hinweis';
        extract((new DispositionList())->load($this->db, $day, 1), EXTR_SKIP);
        ob_start();
        require dirname(__DIR__, 3) . '/src/dispo-view.php';
        $html = ob_get_clean();
        self::assertNotFalse($html);

        $fixture = dirname(__DIR__, 3) . '/tests/fixtures/dispo-view-pin.html';
        if (getenv('UPDATE_DISPO_VIEW_PIN') === '1') {
            self::assertNotFalse(file_put_contents($fixture, $html));
        }

        self::assertFileExists($fixture);
        self::assertSame(file_get_contents($fixture), $html);
    }
}
