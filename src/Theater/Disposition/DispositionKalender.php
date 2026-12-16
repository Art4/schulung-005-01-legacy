<?php

declare(strict_types=1);

namespace Theater\Disposition;

use Theater\DispoFehler;

/**
 * Kalender / Zeit helpers (incl. band/schnitt) formerly on {@see DispositionSupport}.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.ShortMethodName")
 */
final class DispositionKalender
{
    public function z(string $t, string $u = '00:00'): int
    {
        return (int) (strtotime($t . ' ' . $u . ' UTC') / 60);
    }

    public function datum(mixed $t): bool
    {
        return is_string($t) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $t)
            && gmdate('Y-m-d', $this->z($t) * 60) === $t;
    }

    public function kalender(mixed $t): string
    {
        return is_string($t) && $this->datum($t) ? $t : '2026-11-16';
    }

    public function zeitraum(mixed $t, mixed $s, mixed $e): void
    {
        /** @var string $s */
        /** @var string $e */
        if (!$this->datum($t) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $s)
            || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $e) || $s == $e) {
            throw new DispoFehler('Datum und Uhrzeiten prüfen. Beginn und Ende müssen verschieden sein.');
        }
    }

    /**
     * @param array<string, mixed> $x
     *
     * @return array{0: int, 1: int}
     */
    public function band(array $x): array
    {
        /** @var string $day */
        $day = $x['day'];
        /** @var string $start */
        $start = $x['start'];
        /** @var string $end */
        $end = $x['end'];

        return [$this->z($day, $start), $this->z($day, $end) + ($end < $start ? 1440 : 0)];
    }

    public function schnitt(int|float $a, int|float $b, int|float $c, int|float $d): bool
    {
        return $a < $d && $c < $b;
    }
}
