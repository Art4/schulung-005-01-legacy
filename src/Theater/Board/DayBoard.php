<?php

declare(strict_types=1);

namespace Theater\Board;

use PDO;
use Theater\Disposition\DispositionFreeze;
use Theater\Disposition\DispositionPersonConstraints;
use Theater\Disposition\DispositionWahl;
use Theater\DispoFehler;
use Theater\Disposition\DispositionLifecycle;
use Theater\Disposition\DispositionSupport;
use Theater\Rehearsal\RehearsalGuard;
use Theater\Persistence\Db;
use Theater\Http\ViewHelpers;

/**
 * Day-level Disposition ops formerly inline in {@see DispositionController::tagAction()}.
 * Gast-Absage / Auxiliary / Probe overlap for Zusatz live in {@see DispositionPersonConstraints}.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 */
final class DayBoard
{
    /**
     * @param array<string, mixed> $form
     *
     * @SuppressWarnings("PHPMD.ElseExpression")
     */
    public function apply(PDO $db, array $form): int
    {
        /** @var string $dayRaw */
        $dayRaw = (new ViewHelpers())->val($form, 'day');
        $day = (new DispositionSupport())->kalender($dayRaw);
        /** @var string $op */
        $op = (new ViewHelpers())->val($form, 'op');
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
        /** @var int|float|string $idRaw */
        $idRaw = (new ViewHelpers())->val($form, 'id');
        $r = (new DispositionSupport())->termin($db, (int) $idRaw);
        $reason = (new ViewHelpers())->val($form, 'release') == 'anderweitig' ? 'anderweitig zugesagt' : 'Absage empfangen';
        /** @var int|float|string $personRaw */
        $personRaw = (new ViewHelpers())->val($form, 'person');
        (new Db())->q(
            $db,
            'UPDATE guest_hold SET release=? WHERE rehearsal=? AND person=? AND release IS NULL',
            [$reason, $r['id'], (int) $personRaw],
        );
        (new DispositionLifecycle())->freigabe($db, $r, 'Gastfreigabe: ' . $reason);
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
        (new Db())->q($db, 'INSERT INTO auxiliary(person,day,start,end,kind) VALUES (?,?,?,?,?)', [$p, $day, $start, $end, $art]);
    }

    /**
     * @param array<string, mixed> $form
     *
     * @return array{0: int, 1: string, 2: string, 3: string, 4: array{0: int, 1: int}}
     */
    private function zusatzEingabe(PDO $db, string $day, array $form): array
    {
        $p = $this->wahl($db, 'person', (new ViewHelpers())->val($form, 'person'));
        /** @var string $start */
        $start = (new ViewHelpers())->val($form, 'start');
        /** @var string $end */
        $end = (new ViewHelpers())->val($form, 'end');
        (new DispositionSupport())->zeitraum($day, $start, $end);
        $art = (new ViewHelpers())->val($form, 'kind') == 'Maske' ? 'Maske' : 'Kostümanprobe';
        if (!$p) {
            throw new DispoFehler('Eine Person für die Bestellung wählen.');
        }

        return [$p, $start, $end, $art, (new DispositionSupport())->band(['day' => $day, 'start' => $start, 'end' => $end])];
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
        $p = $this->wahl($db, 'person', (new ViewHelpers())->val($form, 'person'));
        if (!$p) {
            throw new DispoFehler('Eine Person für das Ensemble wählen.');
        }
        (new Db())->q($db, 'INSERT OR IGNORE INTO member VALUES (1,?)', [$p]);
        foreach ((new Db())->q($db, "SELECT DISTINCT r.* FROM rehearsal r JOIN slot s ON s.rehearsal=r.id
            WHERE s.troupe=1 AND r.status<>'X' AND NOT EXISTS (SELECT 1 FROM frozen f WHERE f.rehearsal=r.id)") as $r) {
            /** @var array<string, mixed> $r */
            (new RehearsalGuard())->assertAllowed($db, $r);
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
        if ((new Db())->one($db, 'SELECT 1 FROM publication WHERE day=?', [$day])) {
            throw new DispoFehler('Für diesen Tag hängt bereits ein Plan aus.');
        }
    }

    private function publicationEinfuegen(PDO $db, string $day): void
    {
        (new Db())->q($db, 'INSERT INTO publication VALUES (?)', [$day]);
    }

    private function bestaetigteProbenVeroeffentlichen(PDO $db, string $day): void
    {
        $freeze = new DispositionFreeze();
        foreach ((new Db())->q($db, "SELECT * FROM rehearsal WHERE day=? AND status='B'", [$day]) as $r) {
            /** @var array<string, mixed> $r */
            $this->probeImTagesplanFesthalten($db, $day, $r, $freeze);
        }
    }

    /**
     * @param array<string, mixed> $r
     */
    private function probeImTagesplanFesthalten(PDO $db, string $day, array $r, DispositionFreeze $freeze): void
    {
        (new Db())->q($db, 'INSERT INTO published VALUES (?,?,?,?,?,?)', [$day, $r['id'], $r['start'], $r['end'], $r['room'], $r['status']]);
        /** @var int|string|float $rid */
        $rid = $r['id'];
        $freeze->festschreiben($db, (int) $rid);
        (new DispositionLifecycle())->freigabe($db, $r, 'Im Tagesplan veröffentlicht');
    }

    private function wahl(PDO $db, string $table, mixed $val): ?int
    {
        return (new DispositionWahl())->wahl($db, $table, $val);
    }
}
