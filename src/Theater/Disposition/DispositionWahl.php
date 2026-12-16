<?php

declare(strict_types=1);

namespace Theater\Disposition;

use PDO;
use Theater\DispoFehler;
use Theater\Persistence\Db;

/**
 * Foreign-key selection check formerly copied as wahl on Scheduler / Call / DayBoard / controller.
 * Transitional module beside {@see DispositionKalender} until the disposition edge is fully under Theater\.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
final class DispositionWahl
{
    public function wahl(PDO $db, string $table, mixed $val): ?int
    {
        if ($val === '') {
            return null;
        }
        /** @var int|float|string $val */
        $i = (int) $val;
        if (!(new Db())->one($db, "SELECT 1 FROM $table WHERE id=?", [$i])) {
            throw new DispoFehler('Auswahl nicht gefunden.');
        }

        return $i;
    }
}
