<?php

declare(strict_types=1);

/**
 * Proben-Prüflogik formerly inline in {@see pruef()}.
 * Transitional module beside {@see RaumplanService} until the disposition edge is fully under Theater\.
 */
final class RehearsalGuard
{
    /**
     * @param array<string, mixed> $rehearsal
     *
     * @return list<array<string, mixed>>
     */
    public function assertAllowed(PDO $db, array $rehearsal, int $overrideVormerkungen = 0): array
    {
        $z = band($rehearsal);
        $r0 = raum($db, $rehearsal['room']);
        $xx = nummern($db, $rehearsal);
        $confirmed = $rehearsal['status'] == 'B';
        $this->assertBestaetigung($rehearsal, $r0, $confirmed);
        $this->assertPersonen($db, $rehearsal, $xx, $confirmed);

        return $this->collectRaumUndUebergaenge($db, $rehearsal, $r0, $z, $xx, $confirmed, $overrideVormerkungen);
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $r0
     */
    private function assertBestaetigung(array $rehearsal, array $r0, bool $confirmed): void
    {
        if (!$confirmed) {
            return;
        }
        if ($rehearsal['barefoot'] && $rehearsal['kind'] != 'L' && !$r0['floor_ok']) {
            throw new DispoFehler('Die Bodenfreigabe für diese Probe fehlt.');
        }
        if ($rehearsal['cues'] && !$rehearsal['insp']) {
            throw new DispoFehler('Für die technischen Zeichen fehlt die Inspizienz.');
        }
        if ($rehearsal['stunt'] && $rehearsal['full_run'] && !$rehearsal['stunt_coord']) {
            throw new DispoFehler('Für den vollständigen Durchlauf fehlt die Stuntkoordination.');
        }
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param list<array<int, mixed>> $xx
     */
    private function assertPersonen(PDO $db, array $rehearsal, array $xx, bool $confirmed): void
    {
        foreach ($xx as $i => $aa) {
            if ($confirmed && $aa[0] == 1 && !$rehearsal['approved'] && gmdate('N', $aa[1] * 60) == 1
                && $aa[1] % 1440 < 660) {
                throw new DispoFehler('Für Klaus Kinski fehlt die Dispositionsfreigabe.');
            }
            if ($confirmed && $aa[4] && !one(
                $db,
                'SELECT 1 FROM qual WHERE person=? AND role=? AND lang=?',
                [$aa[0], $aa[4], sprache($db, $rehearsal)],
            )) {
                throw new DispoFehler('Für diese Rolle fehlt die Sprachfreigabe.');
            }
            for ($j = 0; $j < $i; $j++) {
                $bb = $xx[$j];
                if ($aa[0] == $bb[0] && schnitt($aa[1], $aa[2], $bb[1], $bb[2])
                    && (($aa[4] && $bb[4] && $aa[4] != $bb[4]) || $aa[6] != $bb[6])) {
                    throw new DispoFehler(personName($db, $aa[0]) . ' hat zwei gleichzeitige Einsätze in dieser Probe.');
                }
            }
            foreach (q(
                $db,
                'SELECT * FROM auxiliary WHERE person=? AND day BETWEEN date(?,\'-1 day\') AND date(?,\'+1 day\')',
                [$aa[0], $rehearsal['day'], $rehearsal['day']],
            ) as $aw) {
                $b = band($aw);
                if (schnitt($aa[1], $aa[2], $b[0], $b[1])) {
                    throw new DispoFehler(personName($db, $aa[0]) . ' ist in ' . $aw['kind'] . ' bestellt.');
                }
            }
            if (one(
                $db,
                'SELECT 1 FROM guest_hold WHERE rehearsal<>? AND person=? AND release IS NULL AND a<? AND b>?',
                [$rehearsal['id'], $aa[0], $aa[2], $aa[1]],
            )) {
                throw new DispoFehler('Beim Gast ' . personName($db, $aa[0]) . ' ist eine Absage noch offen.');
            }
        }
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array<string, mixed> $r0
     * @param array{0: int, 1: int} $z
     * @param list<array<int, mixed>> $xx
     *
     * @return list<array<string, mixed>>
     */
    private function collectRaumUndUebergaenge(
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
            if ($rehearsal['room'] == $s['room']) {
                $h = $rehearsal['kind'] == 'T' ? 20 : 0;
                $k = $s['kind'] == 'T' ? 20 : 0;
                $x = np($rehearsal, $r0);
                $y = np($s, $s);
                if ($rehearsal['kind'] == 'T' && $s['kind'] == 'T' && $rehearsal['production'] == $s['production']
                    && $rehearsal['setup'] != '' && $rehearsal['setup'] == $s['setup']) {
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
                }
                if (schnitt($z[0] - $h, $z[1] + $x, $p[0] - $k, $p[1] + $y)) {
                    if ($confirmed && $s['status'] == 'V' && $overrideVormerkungen) {
                        $w[] = $s;
                        continue;
                    }
                    throw new DispoFehler('Raumbelegung kollidiert mit „' . $s['title'] . '“.');
                }
            }
            if ($rehearsal['kind'] == 'F' && $rehearsal['photo_original'] && $s['kind'] == 'F' && $s['photo_original'] == $rehearsal['photo_original']
                && schnitt($z[0], $z[1], $p[0], $p[1])) {
                throw new DispoFehler('Die Originalrequisite ist für „' . $s['title'] . '“ reserviert.');
            }

            foreach (nummern($db, $s) as $bb) {
                foreach ($xx as $aa) {
                    if ($aa[0] != $bb[0]) {
                        continue;
                    }
                    if ($aa[1] <= $bb[1]) {
                        $a = $aa;
                        $b = $bb;
                        $t = $rehearsal;
                    } else {
                        $a = $bb;
                        $b = $aa;
                        $t = $s;
                    }
                    $n = 0;
                    if ($r0['building'] != $s['building']) {
                        $n = $a[3] || $b[3] ? 25 : 12;
                    } elseif ($rehearsal['room'] != $s['room'] && $r0['public_passage'] && $s['public_passage']) {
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
                    }
                    if ($a[0] == 1 && $a[6] == 'R' && $t['kind'] == 'R') {
                        $n = max($n, 30);
                    }
                    if ($a[2] + $n > $b[1]) {
                        throw new DispoFehler(personName($db, $aa[0]) . ' kollidiert mit „' . $s['title'] . '“.');
                    }
                }
            }
        }

        return $w;
    }
}
