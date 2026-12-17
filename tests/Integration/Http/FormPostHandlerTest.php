<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Theater\Http\BesetzungController;
use Theater\Http\DispositionController;
use Theater\Http\FormPostHandler;
use Theater\Http\Request;
use Theater\Http\Response;
use Theater\Persistence\Db;

#[Medium]
#[CoversClass(FormPostHandler::class)]
final class FormPostHandlerTest extends TestCase
{
    private string $dbPath = '';

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testBadTokenIsForbidden(): void
    {
        $_SESSION = ['token' => 'good'];
        $db = $this->sqlite();
        $response = (new FormPostHandler())->handle(
            new Request('/disposition', 'POST', [], ['token' => 'bad', 'op' => 'aushang']),
            $db,
            new DispositionController($db),
            'listeAction',
            '/disposition',
        );

        $this->assertSame(403, $this->statusOf($response));
        $this->assertSame('Formular erneut öffnen und absenden.', $this->bodyOf($response));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testUnknownOpIsBadRequest(): void
    {
        $_SESSION = ['token' => 'tok'];
        $db = $this->sqlite();
        $response = (new FormPostHandler())->handle(
            new Request('/disposition', 'POST', [], [
                'token' => 'tok',
                'op' => 'nonsense',
                'return_day' => '2026-11-16',
            ]),
            $db,
            new DispositionController($db),
            'listeAction',
            '/disposition',
        );

        $this->assertSame(400, $this->statusOf($response));
        $this->assertSame('Unbekannter Vorgang.', $this->bodyOf($response));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testAushangRedirects(): void
    {
        $_SESSION = ['token' => 'tok'];
        $db = $this->sqliteWithProbe();
        $response = (new FormPostHandler())->handle(
            new Request('/disposition', 'POST', [], [
                'token' => 'tok',
                'op' => 'aushang',
                'day' => '2026-11-16',
                'return_day' => '2026-11-16',
            ]),
            $db,
            new DispositionController($db),
            'listeAction',
            '/disposition',
        );

        $this->assertSame(303, $this->statusOf($response));
        $this->assertStringContainsString('/disposition?', $this->headersOf($response)['Location'] ?? '');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDispoFehlerReturns422(): void
    {
        $_SESSION = ['token' => 'tok'];
        $db = $this->sqliteWithProbe();
        $response = (new FormPostHandler())->handle(
            new Request('/disposition', 'POST', [], [
                'token' => 'tok',
                'op' => 'buchen',
                'title' => '',
                'day' => '2026-11-17',
                'start' => '10:00',
                'end' => '11:00',
                'room' => '1',
                'production' => '1',
                'kind' => 'L',
                'language' => '',
                'setup' => '',
                'insp' => '',
                'stunt_coord' => '',
                'photo_original' => '',
                'return_day' => '2026-11-16',
                'id' => '1',
            ]),
            $db,
            new DispositionController($db),
            'listeAction',
            '/disposition',
        );

        $this->assertSame(422, $this->statusOf($response));
        $this->assertStringContainsString('Disposition', $this->bodyOf($response));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testBuchenRedirectUsesTerminDay(): void
    {
        $_SESSION = ['token' => 'tok'];
        $db = $this->sqliteWithProbe();
        $response = (new FormPostHandler())->handle(
            new Request('/disposition', 'POST', [], [
                'token' => 'tok',
                'op' => 'buchen',
                'title' => 'Neue',
                'day' => '2026-11-17',
                'start' => '14:00',
                'end' => '15:00',
                'room' => '1',
                'production' => '1',
                'kind' => 'L',
                'language' => '',
                'setup' => '',
                'insp' => '',
                'stunt_coord' => '',
                'photo_original' => '',
                'return_day' => '2026-11-16',
            ]),
            $db,
            new DispositionController($db),
            'listeAction',
            '/disposition',
        );

        $this->assertSame(303, $this->statusOf($response));
        $location = $this->headersOf($response)['Location'] ?? '';
        $this->assertStringContainsString('day=2026-11-17', $location);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testBesetzungUnknownOpUsesBesetzungMap(): void
    {
        $_SESSION = ['token' => 'tok'];
        $db = $this->sqliteWithProbe();
        (new Db())->q($db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Hamlet','',2,NULL)");
        (new Db())->q($db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);
        (new Db())->q($db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0)', ['de']);
        $response = (new FormPostHandler())->handle(
            new Request('/besetzung', 'POST', [], [
                'token' => 'tok',
                'op' => 'nonsense',
                'return_day' => '2026-11-16',
            ]),
            $db,
            new BesetzungController($db),
            'indexAction',
            '/besetzung',
        );

        $this->assertSame(400, $this->statusOf($response));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testBesetzungAbdeckungRedirectsViaWechselAction(): void
    {
        $_SESSION = ['token' => 'tok'];
        $db = $this->sqliteWithProbe();
        (new Db())->q($db, "INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Hamlet','',2,NULL)");
        (new Db())->q($db, 'INSERT INTO slot(rehearsal,scene,role) VALUES (1,?,1)', ['1']);
        (new Db())->q($db, 'INSERT INTO qual(role,person,lang,mask) VALUES (1,2,?,0)', ['de']);
        $response = (new FormPostHandler())->handle(
            new Request('/besetzung', 'POST', [], [
                'token' => 'tok',
                'op' => 'abdeckung',
                'role' => '1',
                'id' => '1',
                'person' => '2',
                'day' => '2026-11-16',
                'return_day' => '2026-11-10',
            ]),
            $db,
            new BesetzungController($db),
            'indexAction',
            '/besetzung',
        );

        $this->assertSame(303, $this->statusOf($response));
        $this->assertStringContainsString('/besetzung?', $this->headersOf($response)['Location'] ?? '');
        $this->assertStringContainsString('day=2026-11-10', $this->headersOf($response)['Location'] ?? '');
        $cover = (new Db())->one($db, 'SELECT person FROM cover WHERE rehearsal=? AND role=?', [1, 1]);
        $this->assertNotNull($cover);
        $this->assertSame(2, (int) $cover['person']);
    }

    private function sqlite(): PDO
    {
        $path = tempnam(sys_get_temp_dir(), 'theater-form-');
        $this->assertNotFalse($path);
        $this->dbPath = $path;
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        $this->assertNotFalse($schema);
        $db = new PDO('sqlite:' . $path);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec('PRAGMA foreign_keys=ON');
        $db->exec($schema);

        return $db;
    }

    private function sqliteWithProbe(): PDO
    {
        $db = $this->sqlite();
        (new Db())->q($db, 'INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,?,?,?,?,?)', [
            'Probe 1', 1, 0, 1, 0,
        ]);
        (new Db())->q($db, 'INSERT INTO production(id,name,language) VALUES (1,?,?)', ['Hamlet', 'de']);
        (new Db())->q($db, 'INSERT INTO person(id,name,guest) VALUES (2,?,?)', ['Akteur', 0]);
        (new Db())->q(
            $db,
            "INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,?,?,?,?,?,?,'B','L')",
            ['Ctl-Probe', 1, '2026-11-16', '10:00', '11:00', 1],
        );

        return $db;
    }

    private function statusOf(Response $response): int
    {
        $status = new ReflectionProperty(Response::class, 'status');

        /** @var int */
        $value = $status->getValue($response);

        return $value;
    }

    private function bodyOf(Response $response): string
    {
        $body = new ReflectionProperty(Response::class, 'body');

        return $body->getValue($response);
    }

    /**
     * @return array<string, string>
     */
    private function headersOf(Response $response): array
    {
        $headers = new ReflectionProperty(Response::class, 'headers');

        return $headers->getValue($response);
    }

    protected function tearDown(): void
    {
        if ($this->dbPath !== '' && is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
    }
}
