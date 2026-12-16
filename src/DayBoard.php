<?php

declare(strict_types=1);

/**
 * Day-level Disposition ops formerly inline in {@see DispositionController::tagAction()}.
 * Transitional module beside {@see RehearsalCall} until the disposition edge is fully under Theater\.
 */
final class DayBoard
{
    /**
     * @param array<string, mixed> $form
     */
    public function apply(PDO $db, array $form): int
    {
        $day = kalender(val($form, 'day'));
        $op = val($form, 'op');
        if ($op == 'gast') {
            $r = termin($db, (int) val($form, 'id'));
            $reason = val($form, 'release') == 'anderweitig' ? 'anderweitig zugesagt' : 'Absage empfangen';
            q(
                $db,
                'UPDATE guest_hold SET release=? WHERE rehearsal=? AND person=? AND release IS NULL',
                [$reason, $r['id'], (int) val($form, 'person')],
            );
            freigabe($db, $r, 'Gastfreigabe: ' . $reason);
        } elseif ($op == 'zusatz') {
            $p = $this->wahl($db, 'person', val($form, 'person'));
            $start = val($form, 'start');
            $end = val($form, 'end');
            zeitraum($day, $start, $end);
            $art = val($form, 'kind') == 'Maske' ? 'Maske' : 'Kostümanprobe';
            if (!$p) {
                throw new DispoFehler('Eine Person für die Bestellung wählen.');
            }
            $fenster = band(['day' => $day, 'start' => $start, 'end' => $end]);
            if (one(
                $db,
                'SELECT 1 FROM guest_hold WHERE person=? AND release IS NULL AND a<? AND b>?',
                [$p, $fenster[1], $fenster[0]],
            )) {
                throw new DispoFehler('Die Absage für diese Person ist noch offen.');
            }
            foreach (q(
                $db,
                "SELECT * FROM rehearsal WHERE status<>'X' AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
                [$day, $day],
            ) as $r) {
                foreach (nummern($db, $r) as $x) {
                    if ($x[0] == $p && schnitt($x[1], $x[2], $fenster[0], $fenster[1])) {
                        throw new DispoFehler('Zusatzbestellung kollidiert mit „' . $r['title'] . '“.');
                    }
                }
            }
            foreach (q(
                $db,
                "SELECT * FROM auxiliary WHERE person=? AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')",
                [$p, $day, $day],
            ) as $x) {
                $b = band($x);
                if (schnitt($b[0], $b[1], $fenster[0], $fenster[1])) {
                    throw new DispoFehler('Es gibt bereits eine Zusatzbestellung.');
                }
            }
            q($db, 'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)', [$p, $day, $start, $end, $art]);
        } elseif ($op == 'mitglied') {
            $p = $this->wahl($db, 'person', val($form, 'person'));
            if (!$p) {
                throw new DispoFehler('Eine Person für das Ensemble wählen.');
            }
            q($db, 'INSERT OR IGNORE INTO member VALUES (1,?)', [$p]);
            foreach (q($db, "SELECT DISTINCT r.* FROM rehearsal r JOIN slot s ON s.rehearsal=r.id
                WHERE s.troupe=1 AND r.status<>'X' AND NOT EXISTS (SELECT 1 FROM frozen f WHERE f.rehearsal=r.id)") as $r) {
                pruef($db, $r);
            }
        } else {
            if (one($db, 'SELECT 1 FROM publication WHERE day=?', [$day])) {
                throw new DispoFehler('Für diesen Tag hängt bereits ein Plan aus.');
            }
            q($db, 'INSERT INTO publication VALUES (?)', [$day]);
            $call = new RehearsalCall();
            foreach (q($db, "SELECT * FROM rehearsal WHERE day=? AND status='B'", [$day]) as $r) {
                q($db, 'INSERT INTO published VALUES (?,?,?,?,?,?)', [$day, $r['id'], $r['start'], $r['end'], $r['room'], $r['status']]);
                $call->festschreiben($db, (int) $r['id']);
                freigabe($db, $r, 'Im Tagesplan veröffentlicht');
            }
        }

        return 0;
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
