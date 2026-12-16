<?php

declare(strict_types=1);

namespace Theater\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Theater\Http\Response;

#[CoversClass(Response::class)]
final class ResponseTest extends TestCase
{
    public function testRedirectSetsLocationAndStatus(): void
    {
        $response = Response::redirect('/brett');
        $status = new ReflectionProperty(Response::class, 'status');
        $headers = new ReflectionProperty(Response::class, 'headers');
        $body = new ReflectionProperty(Response::class, 'body');

        self::assertSame(303, $status->getValue($response));
        self::assertSame(['Location' => '/brett'], $headers->getValue($response));
        self::assertSame('', $body->getValue($response));
    }

    public function testConstructorStoresBodyStatusAndHeaders(): void
    {
        $response = new Response('ok', 201, ['X-Test' => '1']);
        $status = new ReflectionProperty(Response::class, 'status');
        $headers = new ReflectionProperty(Response::class, 'headers');
        $body = new ReflectionProperty(Response::class, 'body');

        self::assertSame(201, $status->getValue($response));
        self::assertSame(['X-Test' => '1'], $headers->getValue($response));
        self::assertSame('ok', $body->getValue($response));
    }

    public function testSendWritesBody(): void
    {
        ob_start();
        (new Response('hallo', 200, ['X-Unit' => 'yes']))->send();
        $out = ob_get_clean();

        self::assertSame('hallo', $out);
    }
}
