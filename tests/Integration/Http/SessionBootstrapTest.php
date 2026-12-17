<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Theater\Http\SessionBootstrap;

#[Medium]
#[CoversClass(SessionBootstrap::class)]
final class SessionBootstrapTest extends TestCase
{
    private string $dbPath = '';

    private string $prevTheaterDb = '';

    protected function tearDown(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        $_SESSION = [];
        if ($this->dbPath !== '') {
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
            if (is_file($this->dbPath)) {
                unlink($this->dbPath);
            }
        }
        if ($this->prevTheaterDb === '') {
            putenv('THEATER_DB');
            unset($_ENV['THEATER_DB']);
        } else {
            putenv('THEATER_DB=' . $this->prevTheaterDb);
            $_ENV['THEATER_DB'] = $this->prevTheaterDb;
        }
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testEnsureStartsSessionAndToken(): void
    {
        $this->pointDbAtTemp();
        $previousUmask = umask(0);

        (new SessionBootstrap())->ensure();
        umask($previousUmask);

        $sessions = $this->dbPath . '.sessions';
        $this->assertSame(PHP_SESSION_ACTIVE, session_status());
        $this->assertDirectoryExists($sessions);
        $this->assertSame($sessions, session_save_path());
        $this->assertSame(0700, fileperms($sessions) & 0777);

        $token = $_SESSION['token'] ?? null;
        $this->assertIsString($token);
        $this->assertSame(48, strlen($token));
        $this->assertMatchesRegularExpression('/^[0-9a-f]{48}$/', $token);

        $this->assertSame('1', (string) ini_get('session.use_strict_mode'));
        $this->assertSame('1', (string) ini_get('session.use_only_cookies'));
        $this->assertSame('1', (string) ini_get('session.cookie_httponly'));
        $this->assertSame('Strict', (string) ini_get('session.cookie_samesite'));
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testEnsurePreservesExistingToken(): void
    {
        $this->pointDbAtTemp();
        (new SessionBootstrap())->ensure();
        $first = $_SESSION['token'];
        $this->assertIsString($first);

        (new SessionBootstrap())->ensure();
        $this->assertSame($first, $_SESSION['token']);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testEnsureThrowsWhenSessionsPathIsAFile(): void
    {
        $this->pointDbAtTemp();
        file_put_contents($this->dbPath . '.sessions', 'not-a-dir');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Sitzungsverzeichnis konnte nicht angelegt werden.');

        (new SessionBootstrap())->ensure();
    }

    private function pointDbAtTemp(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'theater-session-');
        $this->assertNotFalse($path);
        $this->dbPath = $path;
        $prev = getenv('THEATER_DB');
        $this->prevTheaterDb = $prev === false ? '' : $prev;
        putenv('THEATER_DB=' . $this->dbPath);
        $_ENV['THEATER_DB'] = $this->dbPath;
    }
}
