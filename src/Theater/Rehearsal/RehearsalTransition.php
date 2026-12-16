<?php

declare(strict_types=1);

namespace Theater\Rehearsal;

use PDO;
use Theater\DispoFehler;
use Theater\Disposition\DispositionHelpers;
use Theater\Disposition\DispositionKalender;
use Theater\Disposition\DispositionLookups;
use Theater\Persistence\Db;

/**
 * Personenübergänge formerly private on {@see RehearsalClash}.
 * Transitional beside Clash until the disposition edge sits under Theater\.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.UnusedFormalParameter")
 */
final class RehearsalTransition
{
    /**
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $r0
     * @param list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}> $xx
     * @param array<string, mixed> $s
     * @param array{0: int, 1: int} $p band of $s (kept for call-site symmetry with Clash)
     */
    public function assertPersonenUebergaenge(
        PDO $db,
        array $rehearsal,
        array $r0,
        array $xx,
        array $s,
        array $p,
    ): void {
        foreach ((new DispositionHelpers())->nummern($db, $s) as $bb) {
            foreach ($xx as $aa) {
                if ($aa[0] != $bb[0]) {
                    continue;
                }
                [$a, $b, $t] = $this->uebergangPaarung($aa, $bb, $rehearsal, $s);
                $n = $this->uebergangsMinuten($db, $rehearsal, $r0, $s, $a, $b, $t);
                if ($a[2] + $n > $b[1]) {
                    /** @var int|string $person */
                    $person = $aa[0];
                    /** @var string $personLabel */
                    $personLabel = (new DispositionLookups())->personName($db, $person);
                    /** @var string|int|float $title */
                    $title = $s['title'];
                    throw new DispoFehler($personLabel . ' kollidiert mit „' . $title . '“.');
                }
            }
        }
    }

    /**
     * @param array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string} $aa
     * @param array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string} $bb
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $s
     *
     * @return array{0: array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}, 1: array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}, 2: array<string, mixed>}
     */
    private function uebergangPaarung(array $aa, array $bb, array $rehearsal, array $s): array
    {
        if ($aa[1] <= $bb[1]) {
            return [$aa, $bb, $rehearsal];
        }

        return [$bb, $aa, $s];
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $r0
     * @param array<string, mixed> $s
     * @param array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string} $a
     * @param array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string} $b
     * @param array<string, mixed> $t
     */
    private function uebergangsMinuten(
        PDO $db,
        array $rehearsal,
        array $r0,
        array $s,
        array $a,
        array $b,
        array $t,
    ): int {
        $n = 0;
        if ($r0['building'] != $s['building']) {
            $n = $a[3] || $b[3] ? 25 : 12;
        } elseif ($rehearsal['room'] != $s['room'] && $r0['public_passage'] && $s['public_passage']) {
            $n = $this->oeffentlicherDurchgangMinuten($db, $a);
        }
        if ($a[0] == 1 && $a[6] == 'R' && $t['kind'] == 'R') {
            $n = max($n, 30);
        }

        return $n;
    }

    /**
     * @param array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string} $a
     */
    private function oeffentlicherDurchgangMinuten(PDO $db, array $a): int
    {
        $n = 5;
        /** @var int $minuteStamp */
        $minuteStamp = $a[2] * 60;
        $dt = gmdate('Y-m-d', $minuteStamp);
        foreach ((new Db())->q(
            $db,
            "SELECT * FROM admission WHERE day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
            [$dt, $dt],
        ) as $fenster) {
            /** @var array<string, mixed> $fenster */
            $f = (new DispositionKalender())->band($fenster);
            if ((new DispositionKalender())->schnitt($a[2], $a[2] + 5, $f[0], $f[1])) {
                $n = 12;
            }
        }

        return $n;
    }
}
