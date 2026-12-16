<?php

declare(strict_types=1);

/**
 * Termin lifecycle formerly inline in {@see DispositionController::terminAction()}.
 * Transitional module beside {@see RehearsalGuard} until the disposition edge is fully under Theater\.
 */
final class RehearsalScheduler
{
    /**
     * @param array<string, mixed> $form
     */
    public function apply(PDO $db, array $form): int
    {
        $id = (int) val($form, 'id');
        $op = val($form, 'op');
        if ($op == 'absagen') {
            $r = termin($db, $id);
            if ($r['status'] != 'X') {
                raus($db, $r, 'Probe abgesagt');
            }
            return $id;
        }
        $old = $id ? termin($db, $id) : null;
        if ($old && ($old['status'] == 'X') != ($op == 'wieder')) {
            throw new DispoFehler('Diesen Vorgang zuerst in der Terminliste neu öffnen.');
        }
        $day = val($form, 'day');
        $start = val($form, 'start');
        $end = val($form, 'end');
        zeitraum($day, $start, $end);
        $room = (int) val($form, 'room');
        $prod = $old ? $old['production'] : (int) val($form, 'production');
        $title = trim(val($form, 'title'));
        $kind = val($form, 'kind');
        $lang = val($form, 'language');
        if ($title == '' || strlen($title) > 160 || !in_array($kind, ['L', 'R', 'T', 'F'], true)
            || !in_array($lang, ['', 'de', 'en'], true) || !raum($db, $room)
            || !one($db, 'SELECT 1 FROM production WHERE id=?', [$prod])) {
            throw new DispoFehler('Bitte Titel, Produktion, Raum und Probenart prüfen.');
        }

        $s = $op == 'buchen' ? 'B' : ($old && $old['status'] == 'B' ? 'B' : 'V');
        if ($op == 'wieder') {
            $s = $old['previous_status'] ?: 'V';
        }
        $r = ['title' => $title, 'production' => $prod, 'day' => $day, 'start' => $start, 'end' => $end, 'room' => $room, 'status' => $s,
            'kind' => $kind, 'setup' => trim(val($form, 'setup')), 'fog' => (int) isset($form['fog']), 'language' => $lang,
            'order_fixed' => (int) isset($form['order_fixed']), 'cues' => (int) isset($form['cues']),
            'insp' => $this->wahl($db, 'person', val($form, 'insp')), 'barefoot' => (int) isset($form['barefoot']),
            'stunt' => (int) isset($form['stunt']), 'full_run' => (int) ($kind != 'L' && isset($form['full_run'])),
            'stunt_coord' => $this->wahl($db, 'person', val($form, 'stunt_coord')),
            'photo_original' => $this->wahl($db, 'prop', val($form, 'photo_original')), 'approved' => (int) isset($form['approved'])];
        if ($old) {
            $set = [];
            foreach (array_keys($r) as $k) {
                $set[] = $k . '=?';
            }
            q($db, 'UPDATE rehearsal SET ' . implode(',', $set) . ' WHERE id=?', array_merge(array_values($r), [$id]));
        } else {
            q($db, 'INSERT INTO rehearsal (' . implode(',', array_keys($r)) . ') VALUES ('
                . implode(',', array_fill(0, count($r), '?')) . ')', array_values($r));
            $id = (int) $db->lastInsertId();
        }

        $r = termin($db, $id);
        foreach (pruef($db, $r, isset($form['override'])) as $x) {
            raus($db, $x, 'Vormerkung wegen „' . $title . '“ freigegeben');
            freigabe($db, $r, 'Vorrang vor „' . $x['title'] . '“ bestätigt');
        }
        if ($op == 'wieder') {
            q($db, 'UPDATE guest_hold SET release=? WHERE rehearsal=? AND release IS NULL', ['wieder angesetzt', $id]);
            freigabe($db, $r, 'Probe wieder angesetzt');
        } elseif (!$old) {
            freigabe($db, $r, $s == 'B' ? 'Probe angesetzt und bestätigt' : 'Probe vorgemerkt');
        } else {
            $alt = $old['day'] . ' ' . $old['start'] . '–' . $old['end'];
            $neu = $day . ' ' . $start . '–' . $end;
            if ($alt != $neu || $old['room'] != $room) {
                freigabe($db, $r, 'Termin geändert: ' . $alt . ' / ' . raum($db, $old['room'])['name']
                    . ' → ' . $neu . ' / ' . raum($db, $room)['name']);
            } else {
                freigabe($db, $r, $old['status'] != $s ? 'Probe bestätigt' : 'Dispositionsdaten geändert');
            }
        }
        if ($r['status'] == 'B' && one($db, 'SELECT 1 FROM publication WHERE day=?', [$r['day']])) {
            $this->festschreiben($db, $r['id']);
        }
        if ($r['approved'] && (!$old || !$old['approved'])) {
            freigabe($db, $r, 'Dispositionsfreigabe erteilt');
        }
        return $id;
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

    private function gefroren(PDO $db, int|string $id): mixed
    {
        return one($db, 'SELECT 1 FROM frozen WHERE rehearsal=?', [$id]);
    }

    private function festschreiben(PDO $db, int|string $id): void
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
}
