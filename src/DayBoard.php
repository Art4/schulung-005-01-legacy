<?php

declare(strict_types=1);

use Theater\Disposition\DispositionFreeze;
use Theater\Disposition\DispositionPersonConstraints;
use Theater\Disposition\DispositionWahl;
use Theater\DispoFehler;

/**
 * Day-level Disposition ops formerly inline in {@see DispositionController::tagAction()}.
 * Gast-Absage / Auxiliary / Probe overlap for Zusatz live in {@see DispositionPersonConstraints}.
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
            $this->gast($db, $form);
        } elseif ($op == 'zusatz') {
            $this->zusatz($db, $day, $form);
        } elseif ($op == 'mitglied') {
            $this->mitglied($db, $form);
        } else {
            $this->aushang($db, $day);
        }

        return 0;
    }

    /**
     * @param array<string, mixed> $form
     */
    private function gast(PDO $db, array $form): void
    {
        $r = termin($db, (int) val($form, 'id'));
        $reason = val($form, 'release') == 'anderweitig' ? 'anderweitig zugesagt' : 'Absage empfangen';
        q(
            $db,
            'UPDATE guest_hold SET release=? WHERE rehearsal=? AND person=? AND release IS NULL',
            [$reason, $r['id'], (int) val($form, 'person')],
        );
        freigabe($db, $r, 'Gastfreigabe: ' . $reason);
    }

    /**
     * @param array<string, mixed> $form
     */
    private function zusatz(PDO $db, string $day, array $form): void
    {
        [$p, $start, $end, $art, $fenster] = $this->zusatzEingabe($db, $day, $form);
        $this->assertKeineOffeneGastAbsage($db, $p, $fenster);
        $this->assertKeineProbeKollision($db, $day, $p, $fenster);
        $this->assertKeineAuxiliaryKollision($db, $day, $p, $fenster);
        q($db, 'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)', [$p, $day, $start, $end, $art]);
    }

    /**
     * @param array<string, mixed> $form
     *
     * @return array{0: int, 1: string, 2: string, 3: string, 4: array{0: int, 1: int}}
     */
    private function zusatzEingabe(PDO $db, string $day, array $form): array
    {
        $p = $this->wahl($db, 'person', val($form, 'person'));
        $start = val($form, 'start');
        $end = val($form, 'end');
        zeitraum($day, $start, $end);
        $art = val($form, 'kind') == 'Maske' ? 'Maske' : 'Kostümanprobe';
        if (!$p) {
            throw new DispoFehler('Eine Person für die Bestellung wählen.');
        }

        return [$p, $start, $end, $art, band(['day' => $day, 'start' => $start, 'end' => $end])];
    }

    /**
     * @param array{0: int, 1: int} $fenster
     */
    private function assertKeineOffeneGastAbsage(PDO $db, int $p, array $fenster): void
    {
        if ((new DispositionPersonConstraints())->hasOpenGastAbsage($db, $p, $fenster[0], $fenster[1])) {
            throw new DispoFehler('Die Absage für diese Person ist noch offen.');
        }
    }

    /**
     * @param array{0: int, 1: int} $fenster
     */
    private function assertKeineProbeKollision(PDO $db, string $day, int $p, array $fenster): void
    {
        $title = (new DispositionPersonConstraints())->overlappingProbeTitle(
            $db,
            $day,
            $p,
            $fenster[0],
            $fenster[1],
        );
        if ($title !== null) {
            throw new DispoFehler('Zusatzbestellung kollidiert mit „' . $title . '“.');
        }
    }

    /**
     * @param array{0: int, 1: int} $fenster
     */
    private function assertKeineAuxiliaryKollision(PDO $db, string $day, int $p, array $fenster): void
    {
        if ((new DispositionPersonConstraints())->overlappingAuxiliary(
            $db,
            $p,
            $day,
            $fenster[0],
            $fenster[1],
        ) !== null) {
            throw new DispoFehler('Es gibt bereits eine Zusatzbestellung.');
        }
    }

    /**
     * @param array<string, mixed> $form
     */
    private function mitglied(PDO $db, array $form): void
    {
        $p = $this->wahl($db, 'person', val($form, 'person'));
        if (!$p) {
            throw new DispoFehler('Eine Person für das Ensemble wählen.');
        }
        q($db, 'INSERT OR IGNORE INTO member VALUES (1,?)', [$p]);
        foreach (q($db, "SELECT DISTINCT r.* FROM rehearsal r JOIN slot s ON s.rehearsal=r.id
            WHERE s.troupe=1 AND r.status<>'X' AND NOT EXISTS (SELECT 1 FROM frozen f WHERE f.rehearsal=r.id)") as $r) {
            pruef($db, $r);
        }
    }

    private function aushang(PDO $db, string $day): void
    {
        $this->assertKeinAushang($db, $day);
        $this->publicationEinfuegen($db, $day);
        $this->bestaetigteProbenVeroeffentlichen($db, $day);
    }

    private function assertKeinAushang(PDO $db, string $day): void
    {
        if (one($db, 'SELECT 1 FROM publication WHERE day=?', [$day])) {
            throw new DispoFehler('Für diesen Tag hängt bereits ein Plan aus.');
        }
    }

    private function publicationEinfuegen(PDO $db, string $day): void
    {
        q($db, 'INSERT INTO publication VALUES (?)', [$day]);
    }

    private function bestaetigteProbenVeroeffentlichen(PDO $db, string $day): void
    {
        $freeze = new DispositionFreeze();
        foreach (q($db, "SELECT * FROM rehearsal WHERE day=? AND status='B'", [$day]) as $r) {
            $this->probeImTagesplanFesthalten($db, $day, $r, $freeze);
        }
    }

    /**
     * @param array<string, mixed> $r
     */
    private function probeImTagesplanFesthalten(PDO $db, string $day, array $r, DispositionFreeze $freeze): void
    {
        q($db, 'INSERT INTO published VALUES (?,?,?,?,?,?)', [$day, $r['id'], $r['start'], $r['end'], $r['room'], $r['status']]);
        $freeze->festschreiben($db, (int) $r['id']);
        freigabe($db, $r, 'Im Tagesplan veröffentlicht');
    }

    private function wahl(PDO $db, string $table, mixed $val): ?int
    {
        return (new DispositionWahl())->wahl($db, $table, $val);
    }
}
