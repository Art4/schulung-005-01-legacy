<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Http;

use AppFront;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Theater\Http\Request;
use Theater\Http\Response;

#[Medium]
#[CoversClass(AppFront::class)]
final class AppFrontTest extends TestCase
{
    private AppFront $front;

    public static function setUpBeforeClass(): void
    {
        require_once dirname(__DIR__, 3) . '/src/index.php';
    }

    protected function setUp(): void
    {
        $this->front = new AppFront();
    }

    public function testUnknownPathIsNotFound(): void
    {
        $response = $this->front->dispatch(new Request('/missing', 'GET', [], []));

        self::assertSame(404, $this->statusOf($response));
        self::assertSame('Seite nicht gefunden.', $this->bodyOf($response));
    }

    public function testPostToBrettIsMethodNotAllowed(): void
    {
        $response = $this->front->dispatch(new Request('/brett', 'POST', [], []));

        self::assertSame(405, $this->statusOf($response));
        self::assertSame('Methode nicht erlaubt.', $this->bodyOf($response));
        self::assertSame('GET', $this->headersOf($response)['Allow'] ?? null);
    }

    public function testRootRedirectsToBrett(): void
    {
        $response = $this->front->dispatch(new Request('/', 'GET', [], []));

        self::assertSame(303, $this->statusOf($response));
        self::assertSame('/brett', $this->headersOf($response)['Location'] ?? null);
    }

    public function testDispatchWrapperMatchesAppFront(): void
    {
        $request = new Request('/missing', 'GET', [], []);
        $viaWrapper = dispatch($request);
        $viaFront = $this->front->dispatch($request);

        self::assertSame($this->statusOf($viaFront), $this->statusOf($viaWrapper));
        self::assertSame($this->bodyOf($viaFront), $this->bodyOf($viaWrapper));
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
