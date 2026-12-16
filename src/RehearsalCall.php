<?php

declare(strict_types=1);

/**
 * Slot Bestellung formerly inline in {@see DispositionController::aufrufAction()}.
 * Transitional module beside {@see RehearsalScheduler} until the disposition edge is fully under Theater\.
 */
final class RehearsalCall
{
    /**
     * @param array<string, mixed> $form
     */
    public function apply(PDO $db, array $form): int
    {
        $r = termin($db, (int) val($form, 'id'));
        if ($r['status'] == 'X') {
            throw new DispoFehler('Die Probe ist abgesagt.');
        }
        $op = val($form, 'op');
        if ($op == 'einsatz') {
            $this->einsatz($db, $r, $form);
        } else {
            $this->slotAendern($db, $r, $form, $op);
        }
        pruef($db, $r);
        if ($r['status'] == 'B' && one($db, 'SELECT 1 FROM publication WHERE day=?', [$r['day']])) {
            $this->festschreiben($db, $r['id']);
        }
        freigabe($db, $r, 'Bestellung geändert');

        return $r['id'];
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $form
     */
    private function einsatz(PDO $db, array $r, array $form): void
    {
        $person = $this->wahl($db, 'person', val($form, 'person'));
        $role = $this->wahl($db, 'role', val($form, 'role'));
        $troupe = val($form, 'troupe') == '1' ? 1 : null;
        $x = val($form, 'a');
        $y = val($form, 'b');
        if ((int) ($person !== null) + (int) ($role !== null) + (int) ($troupe !== null) != 1
            || ($role && !one($db, 'SELECT 1 FROM role WHERE id=? AND production=?', [$role, $r['production']]))
            || (($x !== '' || $y !== '') && (!ctype_digit($x) || !ctype_digit($y) || (int) $x >= (int) $y || (int) $y > 1439))) {
            throw new DispoFehler('Eine Rolle, Person oder Ensemble wählen und das Zeitfenster prüfen.');
        }
        if ($troupe && one($db, 'SELECT 1 FROM frozen WHERE rehearsal=?', [$r['id']])) {
            throw new DispoFehler('Für bereits veröffentlichte Proben einzelne Personen nachbestellen.');
        }
        q(
            $db,
            'INSERT INTO slot(rehearsal,scene,role,person,troupe,a,b,costume,recorded) VALUES (?,?,?,?,?,?,?,?,?)',
            [$r['id'], trim(val($form, 'scene')), $role, $person, $troupe, $x === '' ? null : (int) $x,
                $y === '' ? null : (int) $y, (int) isset($form['costume']), (int) isset($form['recorded'])],
        );
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $form
     */
    private function slotAendern(PDO $db, array $r, array $form, string $op): void
    {
        $s = one($db, 'SELECT * FROM slot WHERE id=? AND rehearsal=?', [(int) val($form, 'slot'), $r['id']]);
        if (!$s) {
            throw new DispoFehler('Bestellung nicht gefunden.');
        }
        if ($op == 'aufnahme') {
            q($db, 'UPDATE slot SET recorded=? WHERE id=?', [1 - $s['recorded'], $s['id']]);

            return;
        }

        $person = $this->wahl($db, 'person', val($form, 'person'));
        if (!$s['troupe'] || !$person) {
            throw new DispoFehler('Ensemble und Person wählen.');
        }
        if ($op == 'gruppen_ausnahme') {
            q($db, 'INSERT OR IGNORE INTO exclusion VALUES (?,?)', [$s['id'], $person]);
            q($db, 'DELETE FROM called WHERE slot=? AND person=?', [$s['id'], $person]);
        } elseif ($op == 'nachbestellen') {
            if ($this->gefroren($db, $r['id'])) {
                q($db, 'INSERT OR IGNORE INTO called VALUES (?,?)', [$s['id'], $person]);
            } else {
                q($db, 'DELETE FROM exclusion WHERE slot=? AND person=?', [$s['id'], $person]);
            }
        }
    }

    public function gefroren(PDO $db, int $id): mixed
    {
        return one($db, 'SELECT 1 FROM frozen WHERE rehearsal=?', [$id]);
    }

    public function festschreiben(PDO $db, int $id): void
    {
        if ($this->gefroren($db, $id)) {
            return;
        }
        $slots = q($db, 'SELECT * FROM slot WHERE rehearsal=? AND troupe IS NOT NULL', [$id])->fetchAll();
        foreach ($slots as $s) {
            foreach (aufruf($db, $s) as $p) {
                q($db, 'INSERT INTO called VALUES (?,?)', [$s['id'], $p]);
            }
        }
        if ($slots) {
            q($db, 'INSERT INTO frozen VALUES (?)', [$id]);
        }
    }

    private function wahl(PDO $db, string $table, mixed $val): ?int
    {
        if ($val === '') {
            return null;
        }
        $i = (int) $val;
        if (!one($db, "SELECT 1 FROM $table WHERE id=?", [$i])) {
            throw new DispoFehler('Auswahl nicht gefunden.');
        }

        return $i;
    }
}
