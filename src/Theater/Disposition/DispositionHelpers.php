<?php

declare(strict_types=1);

namespace Theater\Disposition;

use PDO;
use PDOStatement;
use Theater\DispoFehler;
use Theater\Persistence\Db;

/**
 * Person-slot expansion helpers formerly procedural in dispo.php.
 * Time-window primitives live in {@see DispositionKalender}; language lookup in {@see DispositionLookups}.
 * Pause warnings live in {@see DispositionPausen}. Transitional beside {@see RehearsalGuard}.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.ShortMethodName")
 * @SuppressWarnings("PHPMD.CyclomaticComplexity")
 * @SuppressWarnings("PHPMD.NPathComplexity")
 */
final class DispositionHelpers
{
    /**
     * @param array<string, mixed> $s
     *
     * @return list<int|string>
     */
    public function aufruf(PDO $d, array $s): array
    {
        if ((new Db())->one($d, 'SELECT 1 FROM frozen WHERE rehearsal=?', [$s['rehearsal']])) {
            /** @var list<int|string> $called */
            $called = (new Db())->q($d, 'SELECT person FROM called WHERE slot=?', [$s['id']])->fetchAll(PDO::FETCH_COLUMN);

            return $called;
        }

        /** @var list<int|string> $members */
        $members = (new Db())->q(
            $d,
            'SELECT person FROM member WHERE troupe=? AND person NOT IN (SELECT person FROM exclusion WHERE slot=?)',
            [$s['troupe'], $s['id']],
        )->fetchAll(PDO::FETCH_COLUMN);

        return $members;
    }

    /**
     * @param array<string, mixed> $r
     *
     * @return list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}>
     */
    public function nummern(PDO $d, array $r): array
    {
        $p = (new DispositionKalender())->band($r);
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
        $lng = (new DispositionLookups())->sprache($d, $r);
        while (($s = $sx->fetch()) !== false) {
            /** @var array<string, mixed> $s */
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
        return (new Db())->q(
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
        if ($s['troupe']) {
            return $this->aufruf($d, $s);
        }

        /** @var int|string|null $person */
        $person = $s['role'] ? $s['cast'] : $s['person'];

        return [$person];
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
            /** @var int|float $slotA */
            $slotA = $s['a'];
            /** @var int|float $slotB */
            $slotB = $s['b'];
            $a += $slotA;
            $b = $p[0] + $slotB;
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
                /** @var int|string|float $role */
                $role = $s['role'];
                $k = $n . '/' . $role;
                if (!isset($m[$k]) || $a < $m[$k][1]) {
                    $v = (new Db())->one(
                        $d,
                        'SELECT mask FROM qual WHERE role=? AND person=? AND lang=?',
                        [$role, $n, $lng],
                    );
                    /** @var int|float|string $mask */
                    $mask = $v['mask'] ?? 0;
                    $m[$k] = [$n, $a, (int) $mask];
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
        /** @var list<int|string|null> $tech */
        $tech = [$r['cues'] ? $r['insp'] : null, ($r['stunt'] && $r['full_run']) ? $r['stunt_coord'] : null];
        /** @var array<int, int|string> $kept */
        $kept = array_filter($tech);
        foreach (array_unique($kept) as $v) {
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
}
