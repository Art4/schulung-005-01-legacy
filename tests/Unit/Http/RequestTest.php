<?php

declare(strict_types=1);

namespace Theater\Tests\Unit\Http;

use PHPUnit\Framework\TestCase;
use Theater\Http\Request;

final class RequestTest extends TestCase
{
    public function testPathIsTakenFromUri(): void
    {
        $request = new Request('/dispo?woche=3', 'GET', ['woche' => '3'], []);

        self::assertSame('/dispo', $request->path());
        self::assertSame('GET', $request->method());
        self::assertSame(['woche' => '3'], $request->query());
        self::assertSame([], $request->form());
    }
}