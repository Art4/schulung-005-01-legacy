<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use Theater\Http\AppFront;
use PDO;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;
use Theater\Http\Request;
use Theater\Http\Response;

#[Medium]
#[CoversClass(AppFront::class)]
final class AppFrontTest extends TestCase
{
    private AppFront $front;

    private string $dbPath;

    private string $prevTheaterDb = '';

    protected function setUp(): void
    {
        require_once dirname(__DIR__, 3) . '/public/index.php';

        $this->front = new AppFront();
        $this->dbPath = tempnam(sys_get_temp_dir(), 'theater-front-');
        $this->assertNotFalse($this->dbPath);
        $schema = file_get_contents(dirname(__DIR__, 3) . '/database/schema.sql');
        $this->assertNotFalse($schema);

        $db = new PDO('sqlite:' . $this->dbPath);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->exec('PRAGMA foreign_keys=ON');
        $db->exec($schema);
        $db->exec("INSERT INTO room(id,name,building,public_passage,floor_ok,studio) VALUES (1,'Probe 1',1,0,1,0)");
        $db->exec("INSERT INTO production(id,name,language) VALUES (1,'Hamlet','de')");
        $db->exec("INSERT INTO person(id,name,guest) VALUES (2,'Akteur',0)");
        $db->exec("INSERT INTO role(id,production,name,tag,active,alternate) VALUES (1,1,'Hamlet','',2,NULL)");
        $db->exec("INSERT INTO rehearsal(id,title,production,day,start,end,room,status,kind) VALUES (1,'Front-Probe',1,'2026-11-16','10:00','11:00',1,'B','L')");
        $db = null;

        $prev = getenv('THEATER_DB');
        $this->prevTheaterDb = $prev === false ? '' : $prev;
        putenv('THEATER_DB=' . $this->dbPath);
        $_ENV['THEATER_DB'] = $this->dbPath;
    }

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $_SESSION = [];
        $sessions = $this->dbPath . '.sessions';
        if (is_dir($sessions)) {
            foreach (scandir($sessions) ?: [] as $f) {
                if ($f === '.' || $f === '..') {
                    continue;
                }
                @unlink($sessions . '/' . $f);
            }
            @rmdir($sessions);
        }
        if (is_file($sessions)) {
            @unlink($sessions);
        }
        if (is_file($this->dbPath)) {
            unlink($this->dbPath);
        }
        if ($this->prevTheaterDb === '') {
            putenv('THEATER_DB');
            unset($_ENV['THEATER_DB']);
        } else {
            putenv('THEATER_DB=' . $this->prevTheaterDb);
            $_ENV['THEATER_DB'] = $this->prevTheaterDb;
        }
    }

    public function testUnknownPathIsNotFound(): void
    {
        $response = $this->front->dispatch(new Request('/missing', 'GET', [], []));

        $this->assertSame(404, $this->statusOf($response));
        $this->assertSame('Seite nicht gefunden.', $this->bodyOf($response));
    }

    public function testPostToBrettIsMethodNotAllowed(): void
    {
        $response = $this->front->dispatch(new Request('/brett', 'POST', [], []));

        $this->assertSame(405, $this->statusOf($response));
        $this->assertSame('Methode nicht erlaubt.', $this->bodyOf($response));
        $this->assertSame('GET', $this->headersOf($response)['Allow'] ?? null);
    }

    public function testPostToDispositionAllowsGetPostHeader(): void
    {
        $response = $this->front->dispatch(new Request('/disposition', 'PUT', [], []));

        $this->assertSame(405, $this->statusOf($response));
        $this->assertSame('GET, POST', $this->headersOf($response)['Allow'] ?? null);
    }

    public function testRootRedirectsToBrett(): void
    {
        $response = $this->front->dispatch(new Request('/', 'GET', [], []));

        $this->assertSame(303, $this->statusOf($response));
        $this->assertSame('/brett', $this->headersOf($response)['Location'] ?? null);
    }

    public function testDispatchWrapperMatchesAppFront(): void
    {
        $request = new Request('/missing', 'GET', [], []);
        $viaWrapper = dispatch($request);
        $viaFront = $this->front->dispatch($request);

        $this->assertSame($this->statusOf($viaFront), $this->statusOf($viaWrapper));
        $this->assertSame($this->bodyOf($viaFront), $this->bodyOf($viaWrapper));
    }

    public function testBrettRendersPage(): void
    {
        $response = $this->front->dispatch(new Request('/brett', 'GET', ['day' => '2026-11-16'], []));

        $this->assertSame(200, $this->statusOf($response));
        $this->assertStringContainsString('Schwarzes Brett', $this->bodyOf($response));
        $this->assertStringContainsString('Front-Probe', $this->bodyOf($response));
    }

    public function testRaumplanRendersPage(): void
    {
        $response = $this->front->dispatch(new Request('/raumplan', 'GET', ['day' => '2026-11-16'], []));

        $this->assertSame(200, $this->statusOf($response));
        $body = $this->bodyOf($response);
        $this->assertStringContainsString('Raumplan', $body);
        $this->assertStringContainsString('Bestätigte Proben am 2026-11-16', $body);
        $this->assertStringContainsString('action="/raumplan"', $body);
        $this->assertStringContainsString('Front-Probe', $body);
    }

    public function testAenderungenRendersPage(): void
    {
        $response = $this->front->dispatch(new Request('/aenderungen', 'GET', [], []));

        $this->assertSame(200, $this->statusOf($response));
        $this->assertStringContainsString('Änderungen', $this->bodyOf($response));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testDispositionGetRendersListe(): void
    {
        $response = $this->front->dispatch(new Request('/disposition', 'GET', ['day' => '2026-11-16'], []));

        $this->assertSame(200, $this->statusOf($response));
        $this->assertStringContainsString('Disposition', $this->bodyOf($response));
        $this->assertNotEmpty($_SESSION['token'] ?? null);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testBesetzungGetRendersIndex(): void
    {
        $response = $this->front->dispatch(new Request('/besetzung', 'GET', ['day' => '2026-11-16'], []));

        $this->assertSame(200, $this->statusOf($response));
        $this->assertStringContainsString('Besetzung', $this->bodyOf($response));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPostWithBadTokenIsForbidden(): void
    {
        $response = $this->front->dispatch(new Request('/disposition', 'POST', [], [
            'token' => 'wrong-token',
            'op' => 'aushang',
            'day' => '2026-11-16',
            'return_day' => '2026-11-16',
        ]));

        $this->assertSame(403, $this->statusOf($response));
        $this->assertSame('Formular erneut öffnen und absenden.', $this->bodyOf($response));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPostUnknownOpIsBadRequest(): void
    {
        $this->front->dispatch(new Request('/disposition', 'GET', ['day' => '2026-11-16'], []));
        $token = (string) $_SESSION['token'];

        $response = $this->front->dispatch(new Request('/disposition', 'POST', [], [
            'token' => $token,
            'op' => 'nonsense',
            'day' => '2026-11-16',
            'return_day' => '2026-11-16',
        ]));

        $this->assertSame(400, $this->statusOf($response));
        $this->assertSame('Unbekannter Vorgang.', $this->bodyOf($response));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPostDispositionAushangRedirects(): void
    {
        $this->front->dispatch(new Request('/disposition', 'GET', ['day' => '2026-11-16'], []));
        $token = (string) $_SESSION['token'];

        $response = $this->front->dispatch(new Request('/disposition', 'POST', [], [
            'token' => $token,
            'op' => 'aushang',
            'day' => '2026-11-16',
            'return_day' => '2026-11-16',
        ]));

        $this->assertSame(303, $this->statusOf($response));
        $this->assertStringContainsString('/disposition?', $this->headersOf($response)['Location'] ?? '');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPostDispositionFehlerReturns422(): void
    {
        $db = new PDO('sqlite:' . $this->dbPath);
        $db->exec("INSERT INTO publication VALUES ('2026-11-16')");
        $db = null;

        $this->front->dispatch(new Request('/disposition', 'GET', ['day' => '2026-11-16'], []));
        $token = (string) $_SESSION['token'];

        $response = $this->front->dispatch(new Request('/disposition', 'POST', [], [
            'token' => $token,
            'op' => 'aushang',
            'day' => '2026-11-16',
            'return_day' => '2026-11-16',
            'id' => '1',
        ]));

        $this->assertSame(422, $this->statusOf($response));
        $this->assertStringContainsString('hängt bereits ein Plan aus', $this->bodyOf($response));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPostBesetzungAufhebenRedirects(): void
    {
        $this->front->dispatch(new Request('/besetzung', 'GET', ['day' => '2026-11-16'], []));
        $token = (string) $_SESSION['token'];

        $response = $this->front->dispatch(new Request('/besetzung', 'POST', [], [
            'token' => $token,
            'op' => 'aufheben',
            'role' => '1',
            'day' => '2026-11-16',
            'return_day' => '2026-11-16',
            'person' => '',
        ]));

        $this->assertSame(303, $this->statusOf($response));
        $this->assertStringContainsString('/besetzung?', $this->headersOf($response)['Location'] ?? '');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPostBesetzungKeepsReturnDay(): void
    {
        $db = new PDO('sqlite:' . $this->dbPath);
        $db->exec("INSERT INTO slot(rehearsal,scene,role) VALUES (1,'1',1)");
        $db->exec("INSERT INTO qual(role,person,lang,mask) VALUES (1,2,'de',0)");
        $db = null;

        $this->front->dispatch(new Request('/besetzung', 'GET', ['day' => '2026-11-16'], []));
        $token = (string) $_SESSION['token'];

        $response = $this->front->dispatch(new Request('/besetzung', 'POST', [], [
            'token' => $token,
            'op' => 'abdeckung',
            'role' => '1',
            'id' => '1',
            'person' => '2',
            'day' => '2026-11-16',
            'return_day' => '2026-11-10',
        ]));

        $this->assertSame(303, $this->statusOf($response));
        $this->assertStringContainsString('day=2026-11-10', $this->headersOf($response)['Location'] ?? '');
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testPostDispositionBuchenReturnsIdAndUsesTerminDay(): void
    {
        $this->front->dispatch(new Request('/disposition', 'GET', ['day' => '2026-11-16'], []));
        $token = (string) $_SESSION['token'];

        $response = $this->front->dispatch(new Request('/disposition', 'POST', [], [
            'token' => $token,
            'op' => 'buchen',
            'title' => 'Neue Probe',
            'production' => '1',
            'day' => '2026-11-17',
            'start' => '14:00',
            'end' => '15:00',
            'room' => '1',
            'kind' => 'L',
            'language' => '',
            'setup' => '',
            'insp' => '',
            'stunt_coord' => '',
            'photo_original' => '',
            'return_day' => '2026-11-16',
        ]));

        $this->assertSame(303, $this->statusOf($response));
        $location = $this->headersOf($response)['Location'] ?? '';
        $this->assertStringContainsString('/disposition?', $location);
        $this->assertStringContainsString('day=2026-11-17', $location);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testSessionDirCreationFailureThrows(): void
    {
        file_put_contents($this->dbPath . '.sessions', 'not-a-dir');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Sitzungsverzeichnis konnte nicht angelegt werden.');

        $this->front->dispatch(new Request('/disposition', 'GET', ['day' => '2026-11-16'], []));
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

    /**
     * @return array<string, string>
     */
    private function headersOf(Response $response): array
    {
        $headers = new ReflectionProperty(Response::class, 'headers');

        return $headers->getValue($response);
    }
}
