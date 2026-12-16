<?php

declare(strict_types=1);

use Theater\Disposition\DispositionPersonConstraints;
use Theater\Disposition\DispositionSupport;
use Theater\DispoFehler;

require_once __DIR__ . '/RehearsalClash.php';

/**
 * Proben-Prüflogik formerly inline in {@see pruef()}.
 * Room / Übergang checks live in {@see RehearsalClash}.
 * Gast-Absage / Auxiliary overlap live in {@see DispositionPersonConstraints}.
 * Transitional beside {@see RaumplanService}.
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

        return (new RehearsalClash())->collectRaumUndUebergaenge(
            $db,
            $rehearsal,
            $r0,
            $z,
            $xx,
            $confirmed,
            $overrideVormerkungen,
        );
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
            $this->assertKlausKinskiFreigabe($rehearsal, $aa, $confirmed);
            $this->assertRollenSprachfreigabe($db, $rehearsal, $aa, $confirmed);
            $this->assertKeineDoppelEinsaetze($db, $xx, $i, $aa);
            $this->assertKeineAuxiliaryKollision($db, $rehearsal, $aa);
            $this->assertKeineOffeneGastAbsage($db, $rehearsal, $aa);
        }
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array<int, mixed> $aa
     */
    private function assertKlausKinskiFreigabe(array $rehearsal, array $aa, bool $confirmed): void
    {
        if ($confirmed && $aa[0] == 1 && !$rehearsal['approved'] && gmdate('N', $aa[1] * 60) == 1
            && $aa[1] % 1440 < 660) {
            throw new DispoFehler('Für Klaus Kinski fehlt die Dispositionsfreigabe.');
        }
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array<int, mixed> $aa
     */
    private function assertRollenSprachfreigabe(PDO $db, array $rehearsal, array $aa, bool $confirmed): void
    {
        if ($confirmed && $aa[4] && !(new DispositionSupport())->hatSprachfreigabe(
            $db,
            $aa[0],
            $aa[4],
            sprache($db, $rehearsal),
        )) {
            throw new DispoFehler('Für diese Rolle fehlt die Sprachfreigabe.');
        }
    }

    /**
     * @param list<array<int, mixed>> $xx
     * @param array<int, mixed> $aa
     */
    private function assertKeineDoppelEinsaetze(PDO $db, array $xx, int $i, array $aa): void
    {
        for ($j = 0; $j < $i; $j++) {
            $bb = $xx[$j];
            if ($aa[0] == $bb[0] && schnitt($aa[1], $aa[2], $bb[1], $bb[2])
                && (($aa[4] && $bb[4] && $aa[4] != $bb[4]) || $aa[6] != $bb[6])) {
                throw new DispoFehler(personName($db, $aa[0]) . ' hat zwei gleichzeitige Einsätze in dieser Probe.');
            }
        }
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array<int, mixed> $aa
     */
    private function assertKeineAuxiliaryKollision(PDO $db, array $rehearsal, array $aa): void
    {
        $aw = (new DispositionPersonConstraints())->overlappingAuxiliary(
            $db,
            (int) $aa[0],
            (string) $rehearsal['day'],
            (int) $aa[1],
            (int) $aa[2],
        );
        if ($aw !== null) {
            throw new DispoFehler(personName($db, $aa[0]) . ' ist in ' . $aw['kind'] . ' bestellt.');
        }
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array<int, mixed> $aa
     */
    private function assertKeineOffeneGastAbsage(PDO $db, array $rehearsal, array $aa): void
    {
        if ((new DispositionPersonConstraints())->hasOpenGastAbsage(
            $db,
            (int) $aa[0],
            (int) $aa[1],
            (int) $aa[2],
            (int) $rehearsal['id'],
        )) {
            throw new DispoFehler('Beim Gast ' . personName($db, $aa[0]) . ' ist eine Absage noch offen.');
        }
    }
}
