<?php

declare(strict_types=1);

namespace Theater\Rehearsal;

use PDO;
use Theater\Disposition\DispositionPersonConstraints;
use Theater\DispoFehler;
use Theater\Disposition\DispositionHelpers;
use Theater\Disposition\DispositionKalender;
use Theater\Disposition\DispositionLookups;

/**
 * Proben-Prüflogik formerly inline in procedural {@see pruef()} (retired with ticket 79).
 * Room / Übergang checks live in {@see RehearsalClash}.
 * Gast-Absage / Auxiliary overlap live in {@see DispositionPersonConstraints}.
 * Transitional beside {@see RaumplanService}.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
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
        $z = (new DispositionKalender())->band($rehearsal);
        /** @var int|string $roomId */
        $roomId = $rehearsal['room'];
        /** @var array<string, mixed> $r0 */
        $r0 = (new DispositionLookups())->raum($db, $roomId);
        $xx = (new DispositionHelpers())->nummern($db, $rehearsal);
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
     * @param list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}> $xx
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
     * @param array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string} $aa
     */
    private function assertKlausKinskiFreigabe(array $rehearsal, array $aa, bool $confirmed): void
    {
        /** @var int $minuteStamp */
        $minuteStamp = $aa[1] * 60;
        if ($confirmed && $aa[0] == 1 && !$rehearsal['approved'] && gmdate('N', $minuteStamp) == 1
            && $aa[1] % 1440 < 660) {
            throw new DispoFehler('Für Klaus Kinski fehlt die Dispositionsfreigabe.');
        }
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string} $aa
     */
    private function assertRollenSprachfreigabe(PDO $db, array $rehearsal, array $aa, bool $confirmed): void
    {
        /** @var int|string $person */
        $person = $aa[0];
        /** @var int|string $role */
        $role = $aa[4];
        if ($confirmed && $aa[4] && !(new DispositionLookups())->hatSprachfreigabe(
            $db,
            $person,
            $role,
            (new DispositionLookups())->sprache($db, $rehearsal),
        )) {
            throw new DispoFehler('Für diese Rolle fehlt die Sprachfreigabe.');
        }
    }

    /**
     * @param list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}> $xx
     * @param array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string} $aa
     */
    private function assertKeineDoppelEinsaetze(PDO $db, array $xx, int $i, array $aa): void
    {
        for ($j = 0; $j < $i; $j++) {
            $bb = $xx[$j];
            if ($aa[0] == $bb[0] && (new DispositionKalender())->schnitt($aa[1], $aa[2], $bb[1], $bb[2])
                && (($aa[4] && $bb[4] && $aa[4] != $bb[4]) || $aa[6] != $bb[6])) {
                /** @var int|string $person */
                $person = $aa[0];
                /** @var string $personLabel */
                $personLabel = (new DispositionLookups())->personName($db, $person);
                throw new DispoFehler($personLabel . ' hat zwei gleichzeitige Einsätze in dieser Probe.');
            }
        }
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string} $aa
     */
    private function assertKeineAuxiliaryKollision(PDO $db, array $rehearsal, array $aa): void
    {
        /** @var int|string|float $personId */
        $personId = $aa[0];
        /** @var string|int|float $day */
        $day = $rehearsal['day'];
        $aw = (new DispositionPersonConstraints())->overlappingAuxiliary(
            $db,
            (int) $personId,
            (string) $day,
            (int) $aa[1],
            (int) $aa[2],
        );
        if ($aw !== null) {
            /** @var int|string $person */
            $person = $aa[0];
            /** @var string $personLabel */
            $personLabel = (new DispositionLookups())->personName($db, $person);
            /** @var string|int|float $kind */
            $kind = $aw['kind'];
            throw new DispoFehler($personLabel . ' ist in ' . $kind . ' bestellt.');
        }
    }

    /**
     * @param array<string, mixed> $rehearsal
     * @param array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string} $aa
     */
    private function assertKeineOffeneGastAbsage(PDO $db, array $rehearsal, array $aa): void
    {
        /** @var int|string|float $personId */
        $personId = $aa[0];
        /** @var int|string|float $rehearsalId */
        $rehearsalId = $rehearsal['id'];
        if ((new DispositionPersonConstraints())->hasOpenGastAbsage(
            $db,
            (int) $personId,
            (int) $aa[1],
            (int) $aa[2],
            (int) $rehearsalId,
        )) {
            /** @var int|string $person */
            $person = $aa[0];
            /** @var string $personLabel */
            $personLabel = (new DispositionLookups())->personName($db, $person);
            throw new DispoFehler('Beim Gast ' . $personLabel . ' ist eine Absage noch offen.');
        }
    }
}
