<?php

declare(strict_types=1);

namespace Theater\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Theater\DispoFehler;

#[CoversClass(DispoFehler::class)]
final class DispoFehlerTest extends TestCase
{
    public function testIsRuntimeExceptionWithMessage(): void
    {
        $error = new DispoFehler('Probe nicht gefunden.');

        $this->assertInstanceOf(\RuntimeException::class, $error);
        $this->assertSame('Probe nicht gefunden.', $error->getMessage());
    }
}
