<?php

declare(strict_types=1);

/**
 * Gast-Absage / Auxiliary / Probe–Zusatz overlap formerly on {@see RehearsalGuard} and {@see DayBoard}.
 * Transitional beside those modules until the disposition edge sits under Theater\.
 */
final class DispositionPersonConstraints
{
    /**
     * @return array<string, mixed>|null first overlapping auxiliary row
     */
    public function overlappingAuxiliary(PDO $db, int $person, string $day, int $from, int $to): ?array
    {
        foreach (q(
            $db,
            "SELECT * FROM auxiliary WHERE person=? AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
            [$person, $day, $day],
        ) as $aw) {
            $b = band($aw);
            if (schnitt($from, $to, $b[0], $b[1])) {
                return $aw;
            }
        }

        return null;
    }

    public function hasOpenGastAbsage(
        PDO $db,
        int $person,
        int $from,
        int $to,
        ?int $exceptRehearsal = null,
    ): bool {
        if ($exceptRehearsal !== null) {
            return (bool) one(
                $db,
                'SELECT 1 FROM guest_hold WHERE rehearsal<>? AND person=? AND release IS NULL AND a<? AND b>?',
                [$exceptRehearsal, $person, $to, $from],
            );
        }

        return (bool) one(
            $db,
            'SELECT 1 FROM guest_hold WHERE person=? AND release IS NULL AND a<? AND b>?',
            [$person, $to, $from],
        );
    }

    /**
     * @return string|null title of the first overlapping Probe, if any
     */
    public function overlappingProbeTitle(PDO $db, string $day, int $person, int $from, int $to): ?string
    {
        foreach (q(
            $db,
            "SELECT * FROM rehearsal WHERE status<>'X' AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
            [$day, $day],
        ) as $r) {
            foreach (nummern($db, $r) as $x) {
                if ($x[0] == $person && schnitt($x[1], $x[2], $from, $to)) {
                    return (string) $r['title'];
                }
            }
        }

        return null;
    }
}
