<?php

declare(strict_types=1);

/**
 * Room clash / Requisite / Personenübergänge formerly private on {@see RehearsalGuard}.
 * Transitional module beside {@see RehearsalGuard} until the disposition edge is fully under Theater\.
 */
final class RehearsalClash
{
    /**
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $r0
     * @param array{0: int, 1: int} $z
     * @param list<array<int, mixed>> $xx
     *
     * @return list<array<string, mixed>>
     */
    public function collectRaumUndUebergaenge(
        PDO $db,
        array $rehearsal,
        array $r0,
        array $z,
        array $xx,
        bool $confirmed,
        int $overrideVormerkungen,
    ): array {
        $w = [];
        $rs = q(
            $db,
            "SELECT t.*, x.building, x.public_passage, x.studio FROM rehearsal t JOIN room x ON x.id=t.room
            WHERE t.id<>? AND t.status<>'X' AND t.day BETWEEN date(?,'-2 day') AND date(?,'+2 day')",
            [$rehearsal['id'], $rehearsal['day'], $rehearsal['day']],
        );
        while ($s = $rs->fetch()) {
            $p = band($s);
            $overridden = $this->assertRaumKollision(
                $rehearsal,
                $r0,
                $z,
                $s,
                $p,
                $confirmed,
                $overrideVormerkungen,
            );
            if ($overridden !== null) {
                $w[] = $overridden;
                continue;
            }
            $this->assertOriginalrequisite($rehearsal, $z, $s, $p);
            $this->assertPersonenUebergaenge($db, $rehearsal, $r0, $xx, $s, $p);
        }

        return $w;
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $r0
     * @param array{0: int, 1: int} $z
     * @param array<string, mixed> $s
     * @param array{0: int, 1: int} $p
     *
     * @return array<string, mixed>|null overridden Vormerkung when Override applies
     */
    private function assertRaumKollision(
        array $rehearsal,
        array $r0,
        array $z,
        array $s,
        array $p,
        bool $confirmed,
        int $overrideVormerkungen,
    ): ?array {
        if ($rehearsal['room'] != $s['room']) {
            return null;
        }
        [$h, $k, $x, $y] = $this->raumPuffer($rehearsal, $r0, $z, $s, $p);
        if (!schnitt($z[0] - $h, $z[1] + $x, $p[0] - $k, $p[1] + $y)) {
            return null;
        }

        return $this->raumKollisionErgebnis($s, $confirmed, $overrideVormerkungen);
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $r0
     * @param array{0: int, 1: int} $z
     * @param array<string, mixed> $s
     * @param array{0: int, 1: int} $p
     *
     * @return array{0: int, 1: int, 2: int, 3: int}
     */
    private function raumPuffer(array $rehearsal, array $r0, array $z, array $s, array $p): array
    {
        $h = $rehearsal['kind'] == 'T' ? 20 : 0;
        $k = $s['kind'] == 'T' ? 20 : 0;
        $x = np($rehearsal, $r0);
        $y = np($s, $s);

        return $this->gemeinsamerAufbauPuffer($rehearsal, $z, $s, $p, $h, $k, $x, $y);
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array{0: int, 1: int} $z
     * @param array<string, mixed> $s
     * @param array{0: int, 1: int} $p
     *
     * @return array{0: int, 1: int, 2: int, 3: int}
     */
    private function gemeinsamerAufbauPuffer(
        array $rehearsal,
        array $z,
        array $s,
        array $p,
        int $h,
        int $k,
        int $x,
        int $y,
    ): array {
        if ($rehearsal['kind'] != 'T' || $s['kind'] != 'T' || $rehearsal['production'] != $s['production']
            || $rehearsal['setup'] == '' || $rehearsal['setup'] != $s['setup']) {
            return [$h, $k, $x, $y];
        }
        if ($p[0] >= $z[1]) {
            $k = 0;
            if ($x != 30) {
                $x = 0;
            }
        } elseif ($z[0] >= $p[1]) {
            $h = 0;
            if ($y != 30) {
                $y = 0;
            }
        }

        return [$h, $k, $x, $y];
    }

    /**
     * @param array<string, mixed> $s
     *
     * @return array<string, mixed>|null overridden Vormerkung when Override applies
     */
    private function raumKollisionErgebnis(array $s, bool $confirmed, int $overrideVormerkungen): ?array
    {
        if ($confirmed && $s['status'] == 'V' && $overrideVormerkungen) {
            return $s;
        }
        throw new DispoFehler('Raumbelegung kollidiert mit „' . $s['title'] . '“.');
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array{0: int, 1: int} $z
     * @param array<string, mixed> $s
     * @param array{0: int, 1: int} $p
     */
    private function assertOriginalrequisite(array $rehearsal, array $z, array $s, array $p): void
    {
        if ($rehearsal['kind'] == 'F' && $rehearsal['photo_original'] && $s['kind'] == 'F' && $s['photo_original'] == $rehearsal['photo_original']
            && schnitt($z[0], $z[1], $p[0], $p[1])) {
            throw new DispoFehler('Die Originalrequisite ist für „' . $s['title'] . '“ reserviert.');
        }
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $r0
     * @param list<array<int, mixed>> $xx
     * @param array<string, mixed> $s
     * @param array{0: int, 1: int} $p
     */
    private function assertPersonenUebergaenge(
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
