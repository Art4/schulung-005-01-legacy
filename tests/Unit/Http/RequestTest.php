<?php

declare(strict_types=1);

namespace Theater\Tests\Unit\Http;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Theater\Http\Request;

#[CoversClass(Request::class)]
final class RequestTest extends TestCase
{
    public function testPathIsTakenFromUri(): void
    {
        $request = new Request('/dispo?woche=3', 'GET', ['woche' => '3'], []);

        $this->assertSame('/dispo', $request->path());
        $this->assertSame('GET', $request->method());
        $this->assertSame(['woche' => '3'], $request->query());
        $this->assertSame([], $request->form());
    }
}
