<?php

declare(strict_types=1);

/**
 * Day pause warnings formerly on {@see DispositionHelpers}.
 * Transitional module beside Helpers until the disposition edge is fully under Theater\.
 */
final class DispositionPausen
{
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
            foreach (nummern($d, $r) as $o) {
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
                $m[] = band($row);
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
