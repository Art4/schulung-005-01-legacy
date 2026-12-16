<?php

declare(strict_types=1);

namespace Theater\Casting;

use PDO;
use Theater\DispoFehler;
use Theater\Disposition\DispositionLifecycle;
use Theater\Disposition\DispositionKalender;
use Theater\Disposition\DispositionLookups;
use Theater\Rehearsal\RehearsalGuard;
use Theater\Persistence\Db;
use Theater\Http\ViewHelpers;

/**
 * Besetzung changes formerly inline in {@see BesetzungController::wechselAction()}.
 * Rolle / MiniOrm live beside this module under Theater\Casting.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 */
final class CastChange
{
    /**
     * @param array<string, mixed> $form
     */
    public function apply(PDO $db, MiniOrm $orm, array $form): int
    {
        /** @var int|float|string $roleRaw */
        $roleRaw = (new ViewHelpers())->val($form, 'role');
        $r = $orm->rolle((int) $roleRaw);
        /** @var string $op */
        $op = (new ViewHelpers())->val($form, 'op');
        if ($op == 'abdeckung') {
            return $this->einzelabdeckung($db, $r, $form);
        }

        return $this->stammbesetzung($db, $orm, $r, $form, $op);
    }

    /**
     * @param array<string, mixed> $form
     */
    private function einzelabdeckung(PDO $db, Rolle $r, array $form): int
    {
        $p = $this->einzelabdeckungProbePruefen($db, $r, $form);
        $this->einzelabdeckungCoverSchreiben($db, $r, $p, $form);
        $this->einzelabdeckungNachschreiben($db, $p);

        /** @var int $id */
        $id = $p['id'];

        return $id;
    }

    /**
     * @param array<string, mixed> $form
     *
     * @return array<string, mixed>
     */
    private function einzelabdeckungProbePruefen(PDO $db, Rolle $r, array $form): array
    {
        /** @var int|float|string $idRaw */
        $idRaw = (new ViewHelpers())->val($form, 'id');
        $p = (new DispositionLookups())->termin($db, (int) $idRaw);
        if ($p['production'] != $r->production || !(new Db())->one($db, 'SELECT 1 FROM slot WHERE rehearsal=? AND role=?', [$p['id'], $r->id])) {
            throw new DispoFehler('Die Rolle steht in dieser Probe nicht auf dem Plan.');
        }

        return $p;
    }

    /**
     * @param array<string, mixed> $p
     * @param array<string, mixed> $form
     */
    private function einzelabdeckungCoverSchreiben(PDO $db, Rolle $r, array $p, array $form): void
    {
        if (!(new ViewHelpers())->val($form, 'person')) {
            (new Db())->q($db, 'DELETE FROM cover WHERE rehearsal=? AND role=?', [$p['id'], $r->id]);

            return;
        }
        /** @var int|float|string $personRaw */
        $personRaw = (new ViewHelpers())->val($form, 'person');
        $person = (int) $personRaw;
        /** @var int|string $roleId */
        $roleId = $r->id;
        if (!(new DispositionLookups())->hatSprachfreigabe($db, $person, $roleId, (new DispositionLookups())->sprache($db, $p))) {
            throw new DispoFehler('Für diese Rolle fehlt die Sprachfreigabe.');
        }
        (new Db())->q(
            $db,
            'INSERT INTO cover VALUES (?,?,?) ON CONFLICT(rehearsal,role) DO UPDATE SET person=excluded.person',
            [$p['id'], $r->id, $person],
        );
    }

    /**
     * @param array<string, mixed> $p
     */
    private function einzelabdeckungNachschreiben(PDO $db, array $p): void
    {
        if ($p['status'] != 'X') {
            (new RehearsalGuard())->assertAllowed($db, $p);
        }
        (new DispositionLifecycle())->freigabe($db, $p, 'Einzelabdeckung geändert');
    }

    /**
     * @param array<string, mixed> $form
     */
    private function stammbesetzung(PDO $db, MiniOrm $orm, Rolle $r, array $form, string $op): int
    {
        /** @var string $dayRaw */
        $dayRaw = (new ViewHelpers())->val($form, 'day');
        $from = (new DispositionKalender())->kalender($dayRaw);
        $bisher = $r->active;
        $this->stammbesetzungAnwenden($r, $op);
        $orm->save($r);
        $this->assertKeineBondVampirKonflikt($db, $r);
        $probe = $this->stammbesetzungBetroffeneProben($db, $r, $from);
        $this->vergangeneProbenFesthalten($db, $r, $from, $bisher);
        $this->kuenftigeProbenNachStammbesetzung($db, $r, $probe);

        return 0;
    }

    private function stammbesetzungAnwenden(Rolle $r, string $op): void
    {
        if ($op === 'uebernehmen') {
            if (!$r->alternate) {
                throw new DispoFehler('Für diese Rolle gibt es keine Zweitbesetzung.');
            }
            $bisher = $r->active;
            $r->active = $r->alternate;
            $r->alternate = $bisher;

            return;
        }
        if ($r->active && !$r->alternate) {
            $r->alternate = $r->active;
        }
        $r->active = null;
    }

    private function assertKeineBondVampirKonflikt(PDO $db, Rolle $r): void
    {
        if ((new Db())->one(
            $db,
            "SELECT 1 FROM role a JOIN role b ON a.production=b.production
            WHERE a.production=? AND a.tag='B' AND b.tag='V' AND a.active IS NOT NULL AND b.active IS NOT NULL",
            [$r->production],
        )) {
            throw new DispoFehler('James Bond und der Vampir dürfen in dieser Produktion nicht gleichzeitig aktiv besetzt sein.');
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function stammbesetzungBetroffeneProben(PDO $db, Rolle $r, string $from): array
    {
        /** @var list<array<string, mixed>> $rows */
        $rows = (new Db())->q(
            $db,
            "SELECT DISTINCT t.* FROM rehearsal t JOIN slot s ON s.rehearsal=t.id
            LEFT JOIN cover c ON c.rehearsal=t.id AND c.role=s.role
            WHERE s.role=? AND t.day>=? AND t.status<>'X' AND c.person IS NULL AND NOT EXISTS (SELECT 1 FROM frozen_role f WHERE f.rehearsal=t.id AND f.role=s.role)",
            [$r->id, $from],
        )->fetchAll();

        return $rows;
    }

    private function vergangeneProbenFesthalten(PDO $db, Rolle $r, string $from, mixed $bisher): void
    {
        // Keep the cast of the already elapsed performances.
        if ($bisher) {
            (new Db())->q($db, 'INSERT OR IGNORE INTO cover SELECT DISTINCT t.id,s.role,? FROM rehearsal t JOIN slot s ON s.rehearsal=t.id
                WHERE s.role=? AND t.day<? AND NOT EXISTS
                (SELECT 1 FROM frozen_role f WHERE f.rehearsal=t.id AND f.role=s.role)', [$bisher, $r->id, $from]);

            return;
        }
        (new Db())->q($db, 'INSERT OR IGNORE INTO frozen_role SELECT DISTINCT t.id,s.role FROM rehearsal t JOIN slot s ON s.rehearsal=t.id
            WHERE s.role=? AND t.day<?', [$r->id, $from]);
    }

    /**
     * @param list<array<string, mixed>> $probe
     */
    private function kuenftigeProbenNachStammbesetzung(PDO $db, Rolle $r, array $probe): void
    {
        foreach ($probe as $p) {
            /** @var int|string $active */
            $active = $r->active;
            /** @var int|string $roleId */
            $roleId = $r->id;
            if ($r->active && !(new DispositionLookups())->hatSprachfreigabe(
                $db,
                $active,
                $roleId,
                (new DispositionLookups())->sprache($db, $p),
            )) {
                /** @var string|int|float $title */
                $title = $p['title'];
                throw new DispoFehler('Sprachfreigabe fehlt für „' . $title . '“.');
            }
            (new RehearsalGuard())->assertAllowed($db, $p);
            (new DispositionLifecycle())->freigabe($db, $p, 'Stammbesetzung geändert');
        }
    }
}
