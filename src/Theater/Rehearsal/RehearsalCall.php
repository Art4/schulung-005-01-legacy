<?php

declare(strict_types=1);

namespace Theater\Rehearsal;

use PDO;
use Theater\Disposition\DispositionFreeze;
use Theater\Disposition\DispositionWahl;
use Theater\DispoFehler;
use Theater\Disposition\DispositionLifecycle;
use Theater\Disposition\DispositionSupport;
use Theater\Persistence\Db;
use Theater\Http\ViewHelpers;

/**
 * Slot Bestellung formerly inline in {@see DispositionController::aufrufAction()}.
 * Transitional module beside {@see RehearsalScheduler} until the disposition edge is fully under Theater\.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 */
final class RehearsalCall
{
    /**
     * @param array<string, mixed> $form
     */
    public function apply(PDO $db, array $form): int
    {
        /** @var int|float|string $idRaw */
        $idRaw = (new ViewHelpers())->val($form, 'id');
        $r = (new DispositionSupport())->termin($db, (int) $idRaw);
        if ($r['status'] == 'X') {
            throw new DispoFehler('Die Probe ist abgesagt.');
        }
        /** @var string $op */
        $op = (new ViewHelpers())->val($form, 'op');
        if ($op == 'einsatz') {
            $this->einsatz($db, $r, $form);
        }
        if ($op != 'einsatz') {
            $this->slotAendern($db, $r, $form, $op);
        }
        (new RehearsalGuard())->assertAllowed($db, $r);
        (new DispositionFreeze())->beiAushangFestschreiben($db, $r);
        (new DispositionLifecycle())->freigabe($db, $r, 'Bestellung geändert');

        /** @var int|string|float $id */
        $id = $r['id'];

        return (int) $id;
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $form
     */
    private function einsatz(PDO $db, array $r, array $form): void
    {
        [$person, $role, $troupe, $x, $y] = $this->einsatzAuswahlPruefen($db, $r, $form);
        $this->einsatzSlotEinfuegen($db, $r, $form, $person, $role, $troupe, $x, $y);
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $form
     *
     * @return array{0: ?int, 1: ?int, 2: ?int, 3: string, 4: string}
     */
    private function einsatzAuswahlPruefen(PDO $db, array $r, array $form): array
    {
        $person = $this->wahl($db, 'person', (new ViewHelpers())->val($form, 'person'));
        $role = $this->wahl($db, 'role', (new ViewHelpers())->val($form, 'role'));
        $troupe = (new ViewHelpers())->val($form, 'troupe') == '1' ? 1 : null;
        /** @var string $x */
        $x = (new ViewHelpers())->val($form, 'a');
        /** @var string $y */
        $y = (new ViewHelpers())->val($form, 'b');
        if (!$this->einsatzAuswahlGueltig($db, $r, $person, $role, $troupe, $x, $y)) {
            throw new DispoFehler('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');
        }
        $this->assertEinsatzNichtFrozenEnsemble($db, $r, $troupe);

        return [$person, $role, $troupe, $x, $y];
    }

    /**
     * @param array<string, mixed> $r
     */
    private function einsatzAuswahlGueltig(
        PDO $db,
        array $r,
        ?int $person,
        ?int $role,
        ?int $troupe,
        string $x,
        string $y,
    ): bool {
        if ((int) ($person !== null) + (int) ($role !== null) + (int) ($troupe !== null) != 1) {
            return false;
        }
        if ($role && !(new Db())->one($db, 'SELECT 1 FROM role WHERE id=? AND production=?', [$role, $r['production']])) {
            return false;
        }

        return $this->einsatzFensterGueltig($x, $y);
    }

    private function einsatzFensterGueltig(string $x, string $y): bool
    {
        if ($x === '' && $y === '') {
            return true;
        }

        return ctype_digit($x) && ctype_digit($y) && (int) $x < (int) $y && (int) $y <= 1439;
    }

    /**
     * @param array<string, mixed> $r
     */
    private function assertEinsatzNichtFrozenEnsemble(PDO $db, array $r, ?int $troupe): void
    {
        if ($troupe && (new Db())->one($db, 'SELECT 1 FROM frozen WHERE rehearsal=?', [$r['id']])) {
            throw new DispoFehler('Für bereits veröffentlichte Proben einzelne Personen nachbestellen.');
        }
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $form
     */
    private function einsatzSlotEinfuegen(
        PDO $db,
        array $r,
        array $form,
        ?int $person,
        ?int $role,
        ?int $troupe,
        string $x,
        string $y,
    ): void {
        /** @var string $scene */
        $scene = (new ViewHelpers())->val($form, 'scene');
        (new Db())->q(
            $db,
            'INSERT INTO slot(rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (?,?,?,?,?,?,?,?,?)',
            [$r['id'], trim($scene), $role, $person, $troupe, $x === '' ? null : (int) $x,
                $y === '' ? null : (int) $y, (int) isset($form['costume']), (int) isset($form['recorded'])],
        );
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $form
     */
    private function slotAendern(PDO $db, array $r, array $form, string $op): void
    {
        /** @var int|float|string $slotRaw */
        $slotRaw = (new ViewHelpers())->val($form, 'slot');
        $s = (new Db())->one($db, 'SELECT * FROM slot WHERE id=? AND rehearsal=?', [(int) $slotRaw, $r['id']]);
        if (!$s) {
            throw new DispoFehler('Bestellung nicht gefunden.');
        }
        if ($op == 'aufnahme') {
            $this->aufnahmeUmschalten($db, $s);

            return;
        }

        $person = $this->wahl($db, 'person', (new ViewHelpers())->val($form, 'person'));
        if (!$s['troupe'] || !$person) {
            throw new DispoFehler('Ensemble und Person wählen.');
        }
        if ($op == 'gruppen_ausnahme') {
            $this->gruppenAusnahme($db, $s, $person);
        } elseif ($op == 'nachbestellen') {
            $this->nachbestellen($db, $r, $s, $person);
        }
    }

    /**
     * @param array<string, mixed> $s
     */
    private function aufnahmeUmschalten(PDO $db, array $s): void
    {
        /** @var int $recorded */
        $recorded = $s['recorded'];
        (new Db())->q($db, 'UPDATE slot SET recorded=? WHERE id=?', [1 - $recorded, $s['id']]);
    }

    /**
     * @param array<string, mixed> $s
     */
    private function gruppenAusnahme(PDO $db, array $s, int $person): void
    {
        (new Db())->q($db, 'INSERT OR IGNORE INTO exclusion VALUES (?,?)', [$s['id'], $person]);
        (new Db())->q($db, 'DELETE FROM called WHERE slot=? AND person=?', [$s['id'], $person]);
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $s
     */
    private function nachbestellen(PDO $db, array $r, array $s, int $person): void
    {
        /** @var int|string $rehearsalId */
        $rehearsalId = $r['id'];
        if ((new DispositionFreeze())->gefroren($db, $rehearsalId)) {
            (new Db())->q($db, 'INSERT OR IGNORE INTO called VALUES (?,?)', [$s['id'], $person]);

            return;
        }
        (new Db())->q($db, 'DELETE FROM exclusion WHERE slot=? AND person=?', [$s['id'], $person]);
    }

    private function wahl(PDO $db, string $table, mixed $val): ?int
    {
        return (new DispositionWahl())->wahl($db, $table, $val);
    }
}
