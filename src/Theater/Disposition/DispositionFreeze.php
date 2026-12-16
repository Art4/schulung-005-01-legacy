<?php

declare(strict_types=1);

namespace Theater\Disposition;

use PDO;
use Theater\Persistence\Db;

/**
 * Ensemble freeze formerly duplicated on {@see RehearsalScheduler} and {@see RehearsalCall}.
 * Freeze-when-published policy (`beiAushangFestschreiben`) gathered from those callers.
 * Transitional module beside {@see DispositionLifecycle}.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
final class DispositionFreeze
{
    public function gefroren(PDO $db, int|string $id): mixed
    {
        return (new Db())->one($db, 'SELECT 1 FROM frozen WHERE rehearsal=?', [$id]);
    }

    public function festschreiben(PDO $db, int|string $id): void
    {
        if ($this->gefroren($db, $id)) {
            return;
        }
        /** @var list<array<string, mixed>> $slots */
        $slots = (new Db())->q($db, 'SELECT * FROM slot WHERE rehearsal=? AND troupe IS NOT NULL', [$id])->fetchAll();
        foreach ($slots as $s) {
            foreach ((new DispositionHelpers())->aufruf($db, $s) as $p) {
                (new Db())->q($db, 'INSERT INTO called VALUES (?,?)', [$s['id'], $p]);
            }
        }
        if ($slots) {
            (new Db())->q($db, 'INSERT INTO frozen VALUES (?)', [$id]);
        }
    }

    /**
     * Freeze Ensemble-Aufrufe when the Probe is confirmed and the day already has an Aushang.
     *
     * @param array<string, mixed> $r
     */
    public function beiAushangFestschreiben(PDO $db, array $r): void
    {
        if ($r['status'] == 'B' && (new Db())->one($db, 'SELECT 1 FROM publication WHERE day=?', [$r['day']])) {
            /** @var int|string|float $id */
            $id = $r['id'];
            $this->festschreiben($db, (int) $id);
        }
    }
}
