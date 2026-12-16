<?php

declare(strict_types=1);

/**
 * Ensemble freeze formerly duplicated on {@see RehearsalScheduler} and {@see RehearsalCall}.
 * Transitional module beside {@see DispositionLifecycle}.
 */
final class DispositionFreeze
{
    public function gefroren(PDO $db, int|string $id): mixed
    {
        return one($db, 'SELECT 1 FROM frozen WHERE rehearsal=?', [$id]);
    }

    public function festschreiben(PDO $db, int|string $id): void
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
