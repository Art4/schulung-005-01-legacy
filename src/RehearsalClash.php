<?php

declare(strict_types=1);

use Theater\DispoFehler;

require_once __DIR__ . '/RehearsalTransition.php';

/**
 * Room clash / Requisite formerly private on {@see RehearsalGuard}.
 * Personenübergänge live in {@see RehearsalTransition}.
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
            (new RehearsalTransition())->assertPersonenUebergaenge($db, $rehearsal, $r0, $xx, $s, $p);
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

}
