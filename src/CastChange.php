<?php

declare(strict_types=1);

use Theater\Disposition\DispositionSupport;
use Theater\DispoFehler;

require_once __DIR__ . '/CastRoleOrm.php';

/**
 * Besetzung changes formerly inline in {@see BesetzungController::wechselAction()}.
 * Rolle / MiniOrm live in {@see CastRoleOrm.php}. Transitional beside {@see RehearsalGuard}.
 */
final class CastChange
{
    /**
     * @param array<string, mixed> $form
     */
    public function apply(PDO $db, MiniOrm $orm, array $form): int
    {
        $r = $orm->rolle((int) val($form, 'role'));
        $op = val($form, 'op');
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

        return $p['id'];
    }

    /**
     * @param array<string, mixed> $form
     *
     * @return array<string, mixed>
     */
    private function einzelabdeckungProbePruefen(PDO $db, Rolle $r, array $form): array
    {
        $p = termin($db, (int) val($form, 'id'));
        if ($p['production'] != $r->production || !one($db, 'SELECT 1 FROM slot WHERE rehearsal=? AND role=?', [$p['id'], $r->id])) {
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
        if (!val($form, 'person')) {
            q($db, 'DELETE FROM cover WHERE rehearsal=? AND role=?', [$p['id'], $r->id]);

            return;
        }
        $person = (int) val($form, 'person');
        if (!(new DispositionSupport())->hatSprachfreigabe($db, $person, $r->id, sprache($db, $p))) {
            throw new DispoFehler('Für diese Rolle fehlt die Sprachfreigabe.');
        }
        q(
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
            pruef($db, $p);
        }
        freigabe($db, $p, 'Einzelabdeckung geändert');
    }

    /**
     * @param array<string, mixed> $form
     */
    private function stammbesetzung(PDO $db, MiniOrm $orm, Rolle $r, array $form, string $op): int
    {
        $from = kalender(val($form, 'day'));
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
        if ($op == 'uebernehmen') {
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
        if (one(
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
        return q(
            $db,
            "SELECT DISTINCT t.* FROM rehearsal t JOIN slot s ON s.rehearsal=t.id
            LEFT JOIN cover c ON c.rehearsal=t.id AND c.role=s.role
            WHERE s.role=? AND t.day>=? AND t.status<>'X' AND c.person IS NULL AND NOT EXISTS (SELECT 1 FROM frozen_role f WHERE f.rehearsal=t.id AND f.role=s.role)",
            [$r->id, $from],
        )->fetchAll();
    }

    private function vergangeneProbenFesthalten(PDO $db, Rolle $r, string $from, mixed $bisher): void
    {
        // Keep the cast of the already elapsed performances.
        if ($bisher) {
            q($db, 'INSERT OR IGNORE INTO cover SELECT DISTINCT t.id,s.role,? FROM rehearsal t JOIN slot s ON s.rehearsal=t.id
                WHERE s.role=? AND t.day<? AND NOT EXISTS
                (SELECT 1 FROM frozen_role f WHERE f.rehearsal=t.id AND f.role=s.role)', [$bisher, $r->id, $from]);

            return;
        }
        q($db, 'INSERT OR IGNORE INTO frozen_role SELECT DISTINCT t.id,s.role FROM rehearsal t JOIN slot s ON s.rehearsal=t.id
            WHERE s.role=? AND t.day<?', [$r->id, $from]);
    }

    /**
     * @param list<array<string, mixed>> $probe
     */
    private function kuenftigeProbenNachStammbesetzung(PDO $db, Rolle $r, array $probe): void
    {
        foreach ($probe as $p) {
            if ($r->active && !(new DispositionSupport())->hatSprachfreigabe(
                $db,
                $r->active,
                $r->id,
                sprache($db, $p),
            )) {
                throw new DispoFehler('Sprachfreigabe fehlt für „' . $p['title'] . '“.');
            }
            pruef($db, $p);
            freigabe($db, $p, 'Stammbesetzung geändert');
        }
    }
}
