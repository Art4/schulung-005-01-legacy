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
        $this->assertSame('2026-11-16', $kalender->kalender('2026-11-16'));
        $this->assertSame('2026-11-16', $kalender->kalender('x'));

        $this->expectException(DispoFehler::class);
        $kalender->zeitraum('2026-11-16', '10:00', '10:00');
    }

    public function testKalenderKeepsValidDateAndFallsBackOtherwise(): void
    {
        $kalender = new DispositionKalender();
        $this->assertSame('2026-12-01', $kalender->kalender('2026-12-01'));
        $this->assertSame('2026-11-16', $kalender->kalender(20261116));
        $this->assertSame('2026-11-16', $kalender->kalender(null));
        $this->assertSame('2026-11-16', $kalender->kalender('2026-11-32'));
    }

    public function testDatumAndZ(): void
    {
        $kalender = new DispositionKalender();
        $this->assertTrue($kalender->datum('2026-11-16'));
        $this->assertFalse($kalender->datum('2026-11-32'));
        $this->assertGreaterThan(0, $kalender->z('2026-11-16', '10:00'));
    }

    public function testZPinsExactUtcMinutes(): void
    {
        $kalender = new DispositionKalender();
        $this->assertSame(29913120, $kalender->z('2026-11-16'));
        $this->assertSame(29913120, $kalender->z('2026-11-16', '00:00'));
        $this->assertSame(29913720, $kalender->z('2026-11-16', '10:00'));
        $this->assertSame(29913780, $kalender->z('2026-11-16', '11:00'));
    }

    public function testDatumRejectsJunkPrefixSuffixNewlineAndNonString(): void
    {
        $kalender = new DispositionKalender();
        $this->assertFalse($kalender->datum('x2026-11-16'));
        $this->assertFalse($kalender->datum('2026-11-16x'));
        $this->assertFalse($kalender->datum("2026-11-16\n"));
        $this->assertFalse($kalender->datum(20261116));
        $this->assertFalse($kalender->datum(null));
        $this->assertFalse($kalender->datum(['2026-11-16']));
    }

    public function testZeitraumAcceptsValidDistinctTimes(): void
    {
        $kalender = new DispositionKalender();
        $kalender->zeitraum('2026-11-16', '10:00', '11:00');
        $kalender->zeitraum('2026-11-16', '23:00', '01:00');
        $kalender->zeitraum('2026-11-16', '00:00', '23:59');
        $this->addToAssertionCount(1);
    }

    public function testZeitraumRejectsInvalidStartFormats(): void
    {
        $kalender = new DispositionKalender();
        foreach (['x10:00', '10:00x', "10:00\n", '24:00', '10:60', '1:00', ''] as $bad) {
            try {
                $kalender->zeitraum('2026-11-16', $bad, '11:00');
                $this->fail('expected DispoFehler for start ' . var_export($bad, true));
            } catch (DispoFehler $e) {
                $this->assertSame(
                    'Datum und Uhrzeiten prüfen. Beginn und Ende müssen verschieden sein.',
                    $e->getMessage()
                );
            }
        }
    }

    public function testZeitraumRejectsInvalidEndFormats(): void
    {
        $kalender = new DispositionKalender();
        foreach (['x11:00', '11:00x', "11:00\n", '24:00', '11:60'] as $bad) {
            try {
                $kalender->zeitraum('2026-11-16', '10:00', $bad);
                $this->fail('expected DispoFehler for end ' . var_export($bad, true));
            } catch (DispoFehler $e) {
                $this->assertSame(
                    'Datum und Uhrzeiten prüfen. Beginn und Ende müssen verschieden sein.',
                    $e->getMessage()
                );
            }
        }
    }

    public function testZeitraumRejectsInvalidDateEvenWithValidTimes(): void
    {
        $kalender = new DispositionKalender();
        $this->expectException(DispoFehler::class);
        $kalender->zeitraum('2026-11-32', '10:00', '11:00');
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
        $this->assertCount(2, $band);
        $this->assertSame([29913720, 29913780], $band);
        $this->assertTrue($kalender->schnitt(10, 20, 15, 25));
        $this->assertFalse($kalender->schnitt(10, 15, 15, 20));
    }

    public function testBandAddsDayWhenEndBeforeStartOnly(): void
    {
        $kalender = new DispositionKalender();
        $overnight = $kalender->band([
            'day' => '2026-11-16',
            'start' => '23:00',
            'end' => '01:00',
        ]);
        $this->assertSame(
            [
                $kalender->z('2026-11-16', '23:00'),
                $kalender->z('2026-11-16', '01:00') + 1440,
            ],
            $overnight
        );

        $equal = $kalender->band([
            'day' => '2026-11-16',
            'start' => '10:00',
            'end' => '10:00',
        ]);
        $this->assertSame(
            [
                $kalender->z('2026-11-16', '10:00'),
                $kalender->z('2026-11-16', '10:00'),
            ],
            $equal
        );
    }

    public function testSchnittBoundariesAreStrict(): void
    {
        $kalender = new DispositionKalender();
        $this->assertFalse($kalender->schnitt(10, 20, 20, 30));
        $this->assertFalse($kalender->schnitt(20, 30, 10, 20));
        $this->assertTrue($kalender->schnitt(10, 20, 19, 21));
        $this->assertFalse($kalender->schnitt(10, 20, 20, 20));
    }
}
