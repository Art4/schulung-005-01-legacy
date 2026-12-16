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
 * Termin lifecycle formerly inline in {@see DispositionController::terminAction()}.
 * Transitional module beside {@see RehearsalGuard} until the disposition edge is fully under Theater\.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 * @SuppressWarnings("PHPMD.TooManyPublicMethods")
 */
final class RehearsalScheduler
{
    /**
     * @param array<string, mixed> $form
     */
    public function apply(PDO $db, array $form): int
    {
        /** @var int|float|string $idRaw */
        $idRaw = (new ViewHelpers())->val($form, 'id');
        $id = (int) $idRaw;
        /** @var string $op */
        $op = (new ViewHelpers())->val($form, 'op');
        if ($op == 'absagen') {
            return $this->absagen($db, $id);
        }

        $old = $id ? (new DispositionSupport())->termin($db, $id) : null;
        if ($old && ($old['status'] == 'X') != ($op == 'wieder')) {
            throw new DispoFehler('Diesen Vorgang zuerst in der Terminliste neu öffnen.');
        }

        $r = $this->validierenUndBauen($db, $form, $old, $op);
        $id = $this->persistieren($db, $r, $id, $old !== null);
        $r = (new DispositionSupport())->termin($db, $id);
        $this->nachbuchung($db, $form, $r, $old, $op);

        return $id;
    }

    private function absagen(PDO $db, int $id): int
    {
        $r = (new DispositionSupport())->termin($db, $id);
        if ($r['status'] != 'X') {
            (new DispositionLifecycle())->raus($db, $r, 'Probe abgesagt');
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
        /** @var string $day */
        $day = (new ViewHelpers())->val($form, 'day');
        /** @var string $start */
        $start = (new ViewHelpers())->val($form, 'start');
        /** @var string $end */
        $end = (new ViewHelpers())->val($form, 'end');
        (new DispositionSupport())->zeitraum($day, $start, $end);
        /** @var int|float|string $roomRaw */
        $roomRaw = (new ViewHelpers())->val($form, 'room');
        $room = (int) $roomRaw;
        /** @var int|string|float $prodRaw */
        $prodRaw = $old ? $old['production'] : (new ViewHelpers())->val($form, 'production');
        $prod = (int) $prodRaw;
        /** @var string $titleRaw */
        $titleRaw = (new ViewHelpers())->val($form, 'title');
        $title = trim($titleRaw);
        /** @var string $kind */
        $kind = (new ViewHelpers())->val($form, 'kind');
        /** @var string $lang */
        $lang = (new ViewHelpers())->val($form, 'language');
        if ($title == '' || strlen($title) > 160 || !in_array($kind, ['L', 'R', 'T', 'F'], true)
            || !in_array($lang, ['', 'de', 'en'], true) || !(new DispositionSupport())->raum($db, $room)
            || !(new Db())->one($db, 'SELECT 1 FROM production WHERE id=?', [$prod])) {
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
        /** @var string $setupRaw */
        $setupRaw = (new ViewHelpers())->val($form, 'setup');
        $setup = trim($setupRaw);

        return [
            'title' => $felder['title'], 'production' => $felder['production'], 'day' => $felder['day'],
            'start' => $felder['start'], 'end' => $felder['end'], 'room' => $felder['room'], 'status' => $s,
            'kind' => $kind, 'setup' => $setup, 'fog' => (int) isset($form['fog']),
            'language' => $felder['language'],
            'order_fixed' => (int) isset($form['order_fixed']), 'cues' => (int) isset($form['cues']),
            'insp' => $this->wahl($db, 'person', (new ViewHelpers())->val($form, 'insp')), 'barefoot' => (int) isset($form['barefoot']),
            'stunt' => (int) isset($form['stunt']), 'full_run' => (int) ($kind != 'L' && isset($form['full_run'])),
            'stunt_coord' => $this->wahl($db, 'person', (new ViewHelpers())->val($form, 'stunt_coord')),
            'photo_original' => $this->wahl($db, 'prop', (new ViewHelpers())->val($form, 'photo_original')), 'approved' => (int) isset($form['approved']),
        ];
    }

    /**
     * @param array<string, mixed>|null $old
     */
    private function terminStatusWaehlen(string $op, ?array $old): string
    {
        if ($op == 'wieder') {
            /** @var array<string, mixed> $old */
            /** @var string|null $previous */
            $previous = $old['previous_status'];

            return $previous ?: 'V';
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
            (new Db())->q($db, 'UPDATE rehearsal SET ' . implode(',', $set) . ' WHERE id=?', array_merge(array_values($r), [$id]));

            return $id;
        }

        (new Db())->q($db, 'INSERT INTO rehearsal (' . implode(',', array_keys($r)) . ') VALUES ('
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
        foreach ((new RehearsalGuard())->assertAllowed($db, $r, (int) isset($form['override'])) as $x) {
            /** @var string|int|float $rTitle */
            $rTitle = $r['title'];
            /** @var string|int|float $xTitle */
            $xTitle = $x['title'];
            (new DispositionLifecycle())->raus($db, $x, 'Vormerkung wegen „' . $rTitle . '“ freigegeben');
            (new DispositionLifecycle())->freigabe($db, $r, 'Vorrang vor „' . $xTitle . '“ bestätigt');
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
        (new Db())->q($db, 'UPDATE guest_hold SET release=? WHERE rehearsal=? AND release IS NULL', ['wieder angesetzt', $r['id']]);
        (new DispositionLifecycle())->freigabe($db, $r, 'Probe wieder angesetzt');
    }

    /**
     * @param array<string, mixed> $r
     */
    private function neuAnsetzenJournal(PDO $db, array $r): void
    {
        (new DispositionLifecycle())->freigabe($db, $r, $r['status'] == 'B' ? 'Probe angesetzt und bestätigt' : 'Probe vorgemerkt');
    }

    /**
     * @param array<string, mixed> $old
     * @param array<string, mixed> $r
     *
     * @return array{0: string, 1: string}
     */
    private function terminFensterTexte(array $old, array $r): array
    {
        /** @var string|int|float $oldDay */
        $oldDay = $old['day'];
        /** @var string|int|float $oldStart */
        $oldStart = $old['start'];
        /** @var string|int|float $oldEnd */
        $oldEnd = $old['end'];
        /** @var string|int|float $day */
        $day = $r['day'];
        /** @var string|int|float $start */
        $start = $r['start'];
        /** @var string|int|float $end */
        $end = $r['end'];

        return [
            $oldDay . ' ' . $oldStart . '–' . $oldEnd,
            $day . ' ' . $start . '–' . $end,
        ];
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $old
     */
    private function terminAenderungJournal(PDO $db, array $r, array $old, string $alt, string $neu): void
    {
        /** @var int|string $oldRoom */
        $oldRoom = $old['room'];
        /** @var int|string $newRoom */
        $newRoom = $r['room'];
        /** @var array<string, mixed> $oldRaum */
        $oldRaum = (new DispositionSupport())->raum($db, $oldRoom);
        /** @var array<string, mixed> $newRaum */
        $newRaum = (new DispositionSupport())->raum($db, $newRoom);
        /** @var string|int|float $oldName */
        $oldName = $oldRaum['name'];
        /** @var string|int|float $newName */
        $newName = $newRaum['name'];
        (new DispositionLifecycle())->freigabe($db, $r, 'Termin geändert: ' . $alt . ' / ' . $oldName
            . ' → ' . $neu . ' / ' . $newName);
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed> $old
     */
    private function statusOderDatenJournal(PDO $db, array $r, array $old): void
    {
        (new DispositionLifecycle())->freigabe($db, $r, $old['status'] != $r['status'] ? 'Probe bestätigt' : 'Dispositionsdaten geändert');
    }

    /**
     * @param array<string, mixed> $r
     * @param array<string, mixed>|null $old
     */
    private function dispositionsfreigabeJournal(PDO $db, array $r, ?array $old): void
    {
        if ($r['approved'] && (!$old || !$old['approved'])) {
            (new DispositionLifecycle())->freigabe($db, $r, 'Dispositionsfreigabe erteilt');
        }
    }

    private function wahl(PDO $db, string $table, mixed $val): ?int
    {
        return (new DispositionWahl())->wahl($db, $table, $val);
    }
}
