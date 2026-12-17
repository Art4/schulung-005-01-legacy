<?php

declare(strict_types=1);

namespace Theater\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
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

        $this->assertSame(303, $status->getValue($response));
        $this->assertSame(['Location' => '/brett'], $headers->getValue($response));
        $this->assertSame('', $body->getValue($response));
    }

    public function testConstructorStoresBodyStatusAndHeaders(): void
    {
        $response = new Response('ok', 201, ['X-Test' => '1']);
        $status = new ReflectionProperty(Response::class, 'status');
        $headers = new ReflectionProperty(Response::class, 'headers');
        $body = new ReflectionProperty(Response::class, 'body');

        $this->assertSame(201, $status->getValue($response));
        $this->assertSame(['X-Test' => '1'], $headers->getValue($response));
        $this->assertSame('ok', $body->getValue($response));
    }

    public function testConstructorDefaultStatusIs200(): void
    {
        $response = new Response('ok');
        $status = new ReflectionProperty(Response::class, 'status');
        $this->assertSame(200, $status->getValue($response));
    }

    public function testSendWritesBody(): void
    {
        ob_start();
        (new Response('hallo', 200, ['X-Unit' => 'yes']))->send();
        $out = ob_get_clean();

        $this->assertSame('hallo', $out);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testSendSetsHttpResponseCode(): void
    {
        ob_start();
        (new Response('hallo', 201, ['X-Unit' => 'yes', 'Location' => '/brett']))->send();
        $out = ob_get_clean();

        $this->assertSame('hallo', $out);
        // CLI SAPI does not expose header() via headers_list(); status code still is.
        $this->assertSame(201, http_response_code());
    }
}
