<?php

declare(strict_types=1);

use Theater\Disposition\DispositionFreeze;
use Theater\Disposition\DispositionWahl;
use Theater\DispoFehler;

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
            return $this->absagen($db, $id);
        }

        $old = $id ? termin($db, $id) : null;
        if ($old && ($old['status'] == 'X') != ($op == 'wieder')) {
            throw new DispoFehler('Diesen Vorgang zuerst in der Terminliste neu öffnen.');
        }

        $r = $this->validierenUndBauen($db, $form, $old, $op);
        $id = $this->persistieren($db, $r, $id, $old !== null);
        $r = termin($db, $id);
        $this->nachbuchung($db, $form, $r, $old, $op);

        return $id;
    }

    private function absagen(PDO $db, int $id): int
    {
        $r = termin($db, $id);
        if ($r['status'] != 'X') {
            raus($db, $r, 'Probe abgesagt');
        }

        return $id;
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, mixed>|null $old
     *
     * @return array<string, mixed>
     */
    private function validierenUndBauen(PDO $db, array $form, ?array $old, string $op): array
    {
        $felder = $this->terminFelderPruefen($db, $form, $old);

        return $this->terminZeileBauen($db, $form, $old, $op, $felder);
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, mixed>|null $old
     *
     * @return array{day: string, start: string, end: string, room: int, production: int, title: string, kind: string, language: string}
     */
    private function terminFelderPruefen(PDO $db, array $form, ?array $old): array
    {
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

        return [
            'day' => $day,
            'start' => $start,
            'end' => $end,
            'room' => $room,
            'production' => $prod,
            'title' => $title,
            'kind' => $kind,
            'language' => $lang,
        ];
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, mixed>|null $old
     * @param array{day: string, start: string, end: string, room: int, production: int, title: string, kind: string, language: string} $felder
     *
     * @return array<string, mixed>
     */
    private function terminZeileBauen(PDO $db, array $form, ?array $old, string $op, array $felder): array
    {
        $s = $this->terminStatusWaehlen($op, $old);
        $kind = $felder['kind'];

        return [
            'title' => $felder['title'], 'production' => $felder['production'], 'day' => $felder['day'],
            'start' => $felder['start'], 'end' => $felder['end'], 'room' => $felder['room'], 'status' => $s,
            'kind' => $kind, 'setup' => trim(val($form, 'setup')), 'fog' => (int) isset($form['fog']),
            'language' => $felder['language'],
            'order_fixed' => (int) isset($form['order_fixed']), 'cues' => (int) isset($form['cues']),
            'insp' => $this->wahl($db, 'person', val($form, 'insp')), 'barefoot' => (int) isset($form['barefoot']),
            'stunt' => (int) isset($form['stunt']), 'full_run' => (int) ($kind != 'L' && isset($form['full_run'])),
            'stunt_coord' => $this->wahl($db, 'person', val($form, 'stunt_coord')),
            'photo_original' => $this->wahl($db, 'prop', val($form, 'photo_original')), 'approved' => (int) isset($form['approved']),
        ];
    }

    /**
     * @param array<string, mixed>|null $old
     */
    private function terminStatusWaehlen(string $op, ?array $old): string
    {
        if ($op == 'wieder') {
            return $old['previous_status'] ?: 'V';
        }

        return $op == 'buchen' ? 'B' : ($old && $old['status'] == 'B' ? 'B' : 'V');
    }

    /**
     * @param array<string, mixed> $r
     */
    private function persistieren(PDO $db, array $r, int $id, bool $exists): int
    {
        if ($exists) {
            $set = [];
            foreach (array_keys($r) as $k) {
                $set[] = $k . '=?';
            }
            q($db, 'UPDATE rehearsal SET ' . implode(',', $set) . ' WHERE id=?', array_merge(array_values($r), [$id]));

            return $id;
        }

        q($db, 'INSERT INTO rehearsal (' . implode(',', array_keys($r)) . ') VALUES ('
            . implode(',', array_fill(0, count($r), '?')) . ')', array_values($r));

        return (int) $db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, mixed> $r
     * @param array<string, mixed>|null $old
     */
    private function nachbuchung(PDO $db, array $form, array $r, ?array $old, string $op): void
    {
        $this->vormerkungenFreigeben($db, $form, $r);
        $this->terminJournal($db, $r, $old, $op);
        (new DispositionFreeze())->beiAushangFestschreiben($db, $r);
        $this->dispositionsfreigabeJournal($db, $r, $old);
    }

    /**
     * @param array<string, mixed> $form
     * @param array<string, mixed> $r
     */
    private function vormerkungenFreigeben(PDO $db, array $form, array $r): void
    {
        foreach (pruef($db, $r, isset($form['override'])) as $x) {
            raus($db, $x, 'Vormerkung wegen „' . $r['title'] . '“ freigegeben');
            freigabe($db, $r, 'Vorrang vor „' . $x['title'] . '“ bestätigt');
        }
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed>|null $old
     */
    private function terminJournal(PDO $db, array $r, ?array $old, string $op): void
    {
        if ($op == 'wieder') {
            $this->wiederAnsetzenJournal($db, $r);

            return;
        }
        if (!$old) {
            $this->neuAnsetzenJournal($db, $r);

            return;
        }
        [$alt, $neu] = $this->terminFensterTexte($old, $r);
        if ($alt != $neu || $old['room'] != $r['room']) {
            $this->terminAenderungJournal($db, $r, $old, $alt, $neu);

            return;
        }
        $this->statusOderDatenJournal($db, $r, $old);
    }

    /**
     * @param array<string, mixed> $r
     */
    private function wiederAnsetzenJournal(PDO $db, array $r): void
    {
        q($db, 'UPDATE guest_hold SET release=? WHERE rehearsal=? AND release IS NULL', ['wieder angesetzt', $r['id']]);
        freigabe($db, $r, 'Probe wieder angesetzt');
    }

    /**
     * @param array<string, mixed> $r
     */
    private function neuAnsetzenJournal(PDO $db, array $r): void
    {
        freigabe($db, $r, $r['status'] == 'B' ? 'Probe angesetzt und bestätigt' : 'Probe vorgemerkt');
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, mixed> $r
     *
     * @return array{0: string, 1: string}
     */
    private function terminFensterTexte(array $old, array $r): array
    {
        return [
            $old['day'] . ' ' . $old['start'] . '–' . $old['end'],
            $r['day'] . ' ' . $r['start'] . '–' . $r['end'],
        ];
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $old
     */
    private function terminAenderungJournal(PDO $db, array $r, array $old, string $alt, string $neu): void
    {
        freigabe($db, $r, 'Termin geändert: ' . $alt . ' / ' . raum($db, $old['room'])['name']
            . ' → ' . $neu . ' / ' . raum($db, $r['room'])['name']);
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $old
     */
    private function statusOderDatenJournal(PDO $db, array $r, array $old): void
    {
        freigabe($db, $r, $old['status'] != $r['status'] ? 'Probe bestätigt' : 'Dispositionsdaten geändert');
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed>|null $old
     */
    private function dispositionsfreigabeJournal(PDO $db, array $r, ?array $old): void
    {
        if ($r['approved'] && (!$old || !$old['approved'])) {
            freigabe($db, $r, 'Dispositionsfreigabe erteilt');
        }
    }

    private function wahl(PDO $db, string $table, mixed $val): ?int
    {
        return (new DispositionWahl())->wahl($db, $table, $val);
    }
}
