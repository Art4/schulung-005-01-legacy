<?php

declare(strict_types=1);

namespace Theater\Tests\Integration\Disposition;

use Theater\DispoFehler;
use Theater\Disposition\DispositionKalender;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Medium;
use PHPUnit\Framework\TestCase;

#[Medium]
#[CoversClass(DispositionKalender::class)]
final class DispositionKalenderTest extends TestCase
{
    public function testKalenderAndZeitraum(): void
    {
        $kalender = new DispositionKalender();
        self::assertSame('2026-11-16', $kalender->kalender('2026-11-16'));
        self::assertSame('2026-11-16', $kalender->kalender('x'));

        $this->expectException(DispoFehler::class);
        $kalender->zeitraum('2026-11-16', '10:00', '10:00');
    }

    public function testDatumAndZ(): void
    {
        $kalender = new DispositionKalender();
        self::assertTrue($kalender->datum('2026-11-16'));
        self::assertFalse($kalender->datum('2026-11-32'));
        self::assertGreaterThan(0, $kalender->z('2026-11-16', '10:00'));
    }

    public function testBandAndSchnitt(): void
    {
        $kalender = new DispositionKalender();
        $rehearsal = [
            'day' => '2026-11-16',
            'start' => '10:00',
            'end' => '11:00',
        ];
        $band = $kalender->band($rehearsal);
        self::assertCount(2, $band);
        self::assertTrue($kalender->schnitt(10, 20, 15, 25));
        self::assertFalse($kalender->schnitt(10, 15, 15, 20));
    }
}
