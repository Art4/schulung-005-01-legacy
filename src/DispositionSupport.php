<?php

declare(strict_types=1);

use Theater\DispoFehler;

/**
 * Kalender / Zeit (incl. band/schnitt) and Probe/Raum/Person/Sprache lookups formerly procedural in dispo.php.
 * Transitional module beside {@see DispositionHelpers} until the disposition edge is fully under Theater\.
 */
final class DispositionSupport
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
        return $this->datum($t) ? $t : '2026-11-16';
    }

    public function zeitraum(mixed $t, mixed $s, mixed $e): void
    {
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
        return [$this->z($x['day'], $x['start']), $this->z($x['day'], $x['end']) + ($x['end'] < $x['start'] ? 1440 : 0)];
    }

    public function schnitt(int|float $a, int|float $b, int|float $c, int|float $d): bool
    {
        return $a < $d && $c < $b;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function raum(PDO $d, int|string $i): ?array
    {
        return one($d, 'SELECT * FROM room WHERE id=?', [$i]);
    }

    /**
     * @return array<string, mixed>
     */
    public function termin(PDO $d, int|string $i): array
    {
        $x = one($d, 'SELECT * FROM rehearsal WHERE id=?', [$i]);
        if (!$x) {
            throw new DispoFehler('Probe nicht gefunden.');
        }

        return $x;
    }

    /**
     * @param array<string, mixed> $x
     */
    public function sprache(PDO $d, array $x): mixed
    {
        if ($x['language'] != '') {
            return $x['language'];
        }

        return one($d, 'SELECT language FROM production WHERE id=?', [$x['production']])['language'];
    }

    public function personName(PDO $d, int|string $i): mixed
    {
        return one($d, 'SELECT name FROM person WHERE id=?', [$i])['name'];
    }

    /**
     * Whether person+role has Sprachfreigabe for the given Probensprache.
     */
    public function hatSprachfreigabe(PDO $d, int|string $person, int|string $role, mixed $lang): bool
    {
        return (bool) one(
            $d,
            'SELECT 1 FROM qual WHERE person=? AND role=? AND lang=?',
            [$person, $role, $lang],
        );
    }
}
