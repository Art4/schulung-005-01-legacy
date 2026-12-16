<?php

declare(strict_types=1);

namespace Theater\Disposition;

use PDO;
use Theater\Persistence\Db;

/**
 * Gast-Absage / Auxiliary / Probe–Zusatz overlap formerly on {@see RehearsalGuard} and {@see DayBoard}.
 * Transitional beside those modules until the disposition edge sits under Theater\.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
final class DispositionPersonConstraints
{
    /**
     * @return array<string, mixed>|null first overlapping auxiliary row
     */
    public function overlappingAuxiliary(PDO $db, int $person, string $day, int $from, int $to): ?array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = (new Db())->q(
            $db,
            "SELECT * FROM auxiliary WHERE person=? AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
            [$person, $day, $day],
        )->fetchAll();
        foreach ($rows as $aw) {
            $b = (new DispositionKalender())->band($aw);
            if ((new DispositionKalender())->schnitt($from, $to, $b[0], $b[1])) {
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
            return (bool) (new Db())->one(
                $db,
                'SELECT 1 FROM guest_hold WHERE rehearsal<>? AND person=? AND release IS NULL AND a<? AND b>?',
                [$exceptRehearsal, $person, $to, $from],
            );
        }

        return (bool) (new Db())->one(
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
        /** @var list<array<string, mixed>> $rows */
        $rows = (new Db())->q(
            $db,
            "SELECT * FROM rehearsal WHERE status<>'X' AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
            [$day, $day],
        )->fetchAll();
        foreach ($rows as $r) {
            foreach ((new DispositionHelpers())->nummern($db, $r) as $x) {
                if ($x[0] == $person && (new DispositionKalender())->schnitt($x[1], $x[2], $from, $to)) {
                    /** @var string|int|float $title */
                    $title = $r['title'];

                    return (string) $title;
                }
            }
        }

        return null;
    }
}
