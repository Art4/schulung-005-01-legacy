<?php

declare(strict_types=1);

use Theater\DispoFehler;

/**
 * Personenübergänge formerly private on {@see RehearsalClash}.
 * Transitional beside Clash until the disposition edge sits under Theater\.
 */
final class RehearsalTransition
{
    /**
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $r0
     * @param list<array<int, mixed>> $xx
     * @param array<string, mixed> $s
     * @param array{0: int, 1: int} $p
     */
    public function assertPersonenUebergaenge(
        PDO $db,
        array $rehearsal,
        array $r0,
        array $xx,
        array $s,
        array $p,
    ): void {
        foreach (nummern($db, $s) as $bb) {
            foreach ($xx as $aa) {
                if ($aa[0] != $bb[0]) {
                    continue;
                }
                [$a, $b, $t] = $this->uebergangPaarung($aa, $bb, $rehearsal, $s);
                $n = $this->uebergangsMinuten($db, $rehearsal, $r0, $s, $a, $b, $t);
                if ($a[2] + $n > $b[1]) {
                    throw new DispoFehler(personName($db, $aa[0]) . ' kollidiert mit „' . $s['title'] . '“.');
                }
            }
        }
    }

    /**
     * @param array<int, mixed> $aa
     * @param array<int, mixed> $bb
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $s
     *
     * @return array{0: array<int, mixed>, 1: array<int, mixed>, 2: array<string, mixed>}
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
     * @param array<int, mixed> $a
     * @param array<int, mixed> $b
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
     * @param array<int, mixed> $a
     */
    private function oeffentlicherDurchgangMinuten(PDO $db, array $a): int
    {
        $n = 5;
        $dt = gmdate('Y-m-d', $a[2] * 60);
        foreach (q(
            $db,
            "SELECT * FROM admission WHERE day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
            [$dt, $dt],
        ) as $fenster) {
            $f = band($fenster);
            if (schnitt($a[2], $a[2] + 5, $f[0], $f[1])) {
                $n = 12;
            }
        }

        return $n;
    }
}
