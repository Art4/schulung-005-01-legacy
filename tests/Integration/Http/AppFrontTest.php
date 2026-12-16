<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use PHPUnit\Framework\Attributes\CoversFunction;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Response;
use Theater\Http\Request;

#[Medium]
#[CoversFunction('dispatch')]
final class AppFrontTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once dirname(__DIR__, 3) . '/src/index.php';
    }

    public function testUnknownPathIsNotFound(): void
    {
        $response = dispatch(new Request('/missing', 'GET', [], []));

        self::assertSame(404, $this->statusOf($response));
        self::assertSame('Seite nicht gefunden.', $this->bodyOf($response));
    }

    public function testPostToBrettIsMethodNotAllowed(): void
    {
        $response = dispatch(new Request('/brett', 'POST', [], []));

        self::assertSame(405, $this->statusOf($response));
        self::assertSame('Methode nicht erlaubt.', $this->bodyOf($response));
        self::assertSame('GET', $this->headersOf($response)['Allow'] ?? null);
    }

    public function testRootRedirectsToBrett(): void
    {
        $response = dispatch(new Request('/', 'GET', [], []));

        self::assertSame(303, $this->statusOf($response));
        self::assertSame('/brett', $this->headersOf($response)['Location'] ?? null);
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
