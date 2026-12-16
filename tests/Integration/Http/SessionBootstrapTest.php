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

        (new SessionBootstrap())->ensure();

        $this->assertSame(PHP_SESSION_ACTIVE, session_status());
        $this->assertNotEmpty($_SESSION['token'] ?? null);
        $this->assertDirectoryExists($this->dbPath . '.sessions');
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
