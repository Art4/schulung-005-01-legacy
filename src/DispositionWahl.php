<?php

declare(strict_types=1);

use Theater\DispoFehler;

/**
 * Foreign-key selection check formerly copied as wahl on Scheduler / Call / DayBoard / controller.
 * Transitional module beside {@see DispositionSupport} until the disposition edge is fully under Theater\.
 */
final class DispositionWahl
{
    public function wahl(PDO $db, string $table, mixed $val): ?int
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
}
