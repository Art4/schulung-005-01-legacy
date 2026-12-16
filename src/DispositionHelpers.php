<?php

declare(strict_types=1);

/**
 * Person-slot expansion and pause/transition helpers formerly procedural in dispo.php.
 * Transitional module beside {@see RehearsalGuard} until the disposition edge is fully under Theater\.
 */
final class DispositionHelpers
{
    /**
     * @param array<string, mixed> $x
     *
     * @return array{0: int, 1: int}
     */
    public function band(array $x): array
    {
        return [z($x['day'], $x['start']), z($x['day'], $x['end']) + ($x['end'] < $x['start'] ? 1440 : 0)];
    }

    public function schnitt(int|float $a, int|float $b, int|float $c, int|float $d): bool
    {
        return $a < $d && $c < $b;
    }

    /**
     * @param array<string, mixed> $s
     *
     * @return list<int|string>
     */
    public function aufruf(PDO $d, array $s): array
    {
        if (one($d, 'SELECT 1 FROM frozen WHERE rehearsal=?', [$s['rehearsal']])) {
            return q($d, 'SELECT person FROM called WHERE slot=?', [$s['id']])->fetchAll(PDO::FETCH_COLUMN);
        }

        return q(
            $d,
            'SELECT person FROM member WHERE troupe=? AND person NOT IN (SELECT person FROM exclusion WHERE slot=?)',
            [$s['troupe'], $s['id']],
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * @param array<string, mixed> $r
     *
     * @return list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}>
     */
    public function nummern(PDO $d, array $r): array
    {
        $p = $this->band($r);
        [$l, $m] = $this->slotFenster($d, $r, $p);
        $l = $this->maskenAnhaengen($l, $m);
        $l = $this->technikAnhaengen($r, $p, $l);

        return $l;
    }

    /**
     * @param array<string, mixed> $r
     * @param array{0: int, 1: int} $p
     *
     * @return array{0: list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}>, 1: array<string, array{0: mixed, 1: int|float, 2: int|float}>}
     */
    private function slotFenster(PDO $d, array $r, array $p): array
    {
        $l = [];
        $m = [];
        $sx = $this->slotsMitCast($d, $r);
        $lng = sprache($d, $r);
        while ($s = $sx->fetch()) {
            if ($s['recorded']) {
                continue;
            }
            [$a, $b] = $this->bestellFenster($r, $s, $p);
            $this->slotZeilenAnhaengen($d, $s, $this->slotPersonen($d, $s), $a, $b, $lng, $l, $m);
        }

        return [$l, $m];
    }

    /**
     * @param array<string, mixed> $r
     */
    private function slotsMitCast(PDO $d, array $r): PDOStatement
    {
        return q(
            $d,
            'SELECT s.*, coalesce(c.person, CASE WHEN NOT EXISTS (
            SELECT 1 FROM frozen_role f WHERE f.rehearsal=s.rehearsal AND f.role=s.role) THEN rr.active END) AS cast FROM slot s LEFT JOIN role rr ON rr.id=s.role
        LEFT JOIN cover c ON c.role=s.role AND c.rehearsal=s.rehearsal WHERE s.rehearsal=? ORDER BY s.id',
            [$r['id']],
        );
    }

    /**
     * @param array<string, mixed> $s
     *
     * @return list<int|string|null>
     */
    private function slotPersonen(PDO $d, array $s): array
    {
        return $s['troupe'] ? $this->aufruf($d, $s) : [$s['role'] ? $s['cast'] : $s['person']];
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $s
     * @param array{0: int, 1: int} $p
     *
     * @return array{0: int|float, 1: int|float}
     */
    private function bestellFenster(array $r, array $s, array $p): array
    {
        $a = $p[0];
        $b = $p[1];
        if ($r['order_fixed'] && $s['a'] !== null && $s['b'] !== null) {
            $a += $s['a'];
            $b = $p[0] + $s['b'];
            if ($a < $p[0] || $a >= $b || $b > $p[1]) {
                throw new DispoFehler('Ein Bestellfenster liegt außerhalb der Probe.');
            }
        }

        return [$a, $b];
    }

    /**
     * @param array<string, mixed> $s
     * @param list<int|string|null> $ar
     * @param list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}> $l
     * @param array<string, array{0: mixed, 1: int|float, 2: int|float}> $m
     */
    private function slotZeilenAnhaengen(
        PDO $d,
        array $s,
        array $ar,
        int|float $a,
        int|float $b,
        mixed $lng,
        array &$l,
        array &$m,
    ): void {
        foreach ($ar as $n) {
            if (!$n) {
                continue;
            }
            $l[] = [$n, $a, $b, $s['costume'], $s['role'], $s['scene'], 'R'];
            if ($s['role']) {
                $k = $n . '/' . $s['role'];
                if (!isset($m[$k]) || $a < $m[$k][1]) {
                    $v = one(
                        $d,
                        'SELECT mask FROM qual WHERE role=? AND person=? AND lang=?',
                        [$s['role'], $n, $lng],
                    );
                    $m[$k] = [$n, $a, $v ? $v['mask'] : 0];
                }
            }
        }
    }

    /**
     * @param list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}> $l
     * @param array<string, array{0: mixed, 1: int|float, 2: int|float}> $m
     *
     * @return list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}>
     */
    private function maskenAnhaengen(array $l, array $m): array
    {
        foreach ($m as $y) {
            if ($y[2]) {
                $l[] = [$y[0], $y[1] - $y[2], $y[1], 0, null, '', 'M'];
            }
        }

        return $l;
    }

    /**
     * @param array<string, mixed> $r
     * @param array{0: int, 1: int} $p
     * @param list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}> $l
     *
     * @return list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}>
     */
    private function technikAnhaengen(array $r, array $p, array $l): array
    {
        $tech = [$r['cues'] ? $r['insp'] : null, ($r['stunt'] && $r['full_run']) ? $r['stunt_coord'] : null];
        foreach (array_unique(array_filter($tech)) as $v) {
            $l[] = [$v, $p[0], $p[1], 0, null, '', 'R'];
        }

        return $l;
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $s
     */
    public function np(array $r, array $s): int
    {
        return $r['kind'] == 'T' ? (($r['fog'] && $s['studio']) ? 30 : 15) : 0;
    }

    /**
     * @return list<string>
     */
    public function pausen(PDO $d, string $day): array
    {
        $k = $this->pausenFensterSammeln($d, $day);

        return $this->pausenLueckenPruefen($d, $day, $k);
    }

    /**
     * @return array<int|string, array{r?: array<int, list<array{0: int|float, 1: int|float}>>, m?: list<array{0: int|float, 1: int|float}>}>
     */
    private function pausenFensterSammeln(PDO $d, string $day): array
    {
        $k = [];
        foreach (q($d, "SELECT * FROM rehearsal WHERE status='B' AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')", [$day, $day]) as $r) {
            foreach ($this->nummern($d, $r) as $o) {
                if ($o[2] <= z($day) || $o[1] >= z($day) + 1440) {
                    continue;
                }
                if ($o[6] == 'R') {
                    $k[$o[0]]['r'][$r['id']][] = [$o[1], $o[2]];
                } else {
                    $k[$o[0]]['m'][] = [$o[1], $o[2]];
                }
            }
        }

        return $k;
    }

    /**
     * @param array<int|string, array{r?: array<int, list<array{0: int|float, 1: int|float}>>, m?: list<array{0: int|float, 1: int|float}>}> $k
     *
     * @return list<string>
     */
    private function pausenLueckenPruefen(PDO $d, string $day, array $k): array
    {
        $rtn = [];
        foreach ($k as $i => $ds) {
            $m = $ds['m'] ?? [];
            foreach (q(
                $d,
                "SELECT * FROM auxiliary WHERE person=? AND day BETWEEN date(?,'-1 day') AND ?",
                [$i, $day, $day],
            ) as $row) {
                $m[] = $this->band($row);
            }
            sort($m);
            $p = [];
            foreach ($ds['r'] ?? [] as $bs) {
                $p[] = [min(array_column($bs, 0)), max(array_column($bs, 1))];
            }
            sort($p);
            for ($u = 1; $u < count($p); $u++) {
                $a = $p[$u - 1][1];
                $b = $p[$u][0];
                $size = 0;
                foreach ($m as $t) {
                    if ($t[0] < $b && $t[1] > $a) {
                        $size = max($size, $t[0] - $a);
                        $a = max($a, $t[1]);
                    }
                }
                if (max($size, $b - $a) < 30) {
                    $rtn[] = personName($d, $i) . ' hat vor ' . gmdate('H:i', $b * 60) . ' keine durchgehende Pause von 30 Minuten.';
                }
            }
        }

        return $rtn;
    }
}
