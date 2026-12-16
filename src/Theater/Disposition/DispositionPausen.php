<?php

declare(strict_types=1);

namespace Theater\Disposition;

use PDO;
use Theater\Persistence\Db;

/**
 * Day pause warnings formerly on {@see DispositionHelpers}.
 * Transitional module beside Helpers until the disposition edge is fully under Theater\.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.CountInLoopExpression")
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
     * @return array<int|string, array{r?: array<int|string, list<array{0: int|float, 1: int|float}>>, m?: list<array{0: int|float, 1: int|float}>}>
     */
    private function pausenFensterSammeln(PDO $d, string $day): array
    {
        $k = [];
        /** @var list<array<string, mixed>> $rehearsals */
        $rehearsals = (new Db())->q($d, "SELECT * FROM rehearsal WHERE status='B' AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')", [$day, $day])->fetchAll();
        foreach ($rehearsals as $r) {
            foreach ((new DispositionHelpers())->nummern($d, $r) as $o) {
                if ($o[2] <= (new DispositionKalender())->z($day) || $o[1] >= (new DispositionKalender())->z($day) + 1440) {
                    continue;
                }
                /** @var int|string $person */
                $person = $o[0];
                /** @var int|string $rehearsalId */
                $rehearsalId = $r['id'];
                if ($o[6] == 'R') {
                    $k[$person]['r'][$rehearsalId][] = [$o[1], $o[2]];
                    continue;
                }
                $k[$person]['m'][] = [$o[1], $o[2]];
            }
        }

        return $k;
    }

    /**
     * @param array<int|string, array{r?: array<int|string, list<array{0: int|float, 1: int|float}>>, m?: list<array{0: int|float, 1: int|float}>}> $k
     *
     * @return list<string>
     */
    private function pausenLueckenPruefen(PDO $d, string $day, array $k): array
    {
        $rtn = [];
        foreach ($k as $i => $ds) {
            $m = $ds['m'] ?? [];
            /** @var list<array<string, mixed>> $auxRows */
            $auxRows = (new Db())->q(
                $d,
                "SELECT * FROM auxiliary WHERE person=? AND day BETWEEN date(?,'-1 day') AND ?",
                [$i, $day, $day],
            )->fetchAll();
            foreach ($auxRows as $row) {
                $m[] = (new DispositionKalender())->band($row);
            }
            sort($m);
            $p = [];
            foreach ($ds['r'] ?? [] as $bs) {
                $starts = array_column($bs, 0);
                $ends = array_column($bs, 1);
                /** @var non-empty-list<int|float> $starts */
                /** @var non-empty-list<int|float> $ends */
                $p[] = [min($starts), max($ends)];
            }
            sort($p);
            $blockCount = count($p);
            for ($u = 1; $u < $blockCount; $u++) {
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
                    /** @var string|int|float $name */
                    $name = (new DispositionLookups())->personName($d, $i);
                    $rtn[] = (string) $name . ' hat vor ' . gmdate('H:i', (int) ($b * 60)) . ' keine durchgehende Pause von 30 Minuten.';
                }
            }
        }

        return $rtn;
    }
}
