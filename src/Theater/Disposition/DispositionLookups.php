<?php

declare(strict_types=1);

namespace Theater\Disposition;

use PDO;
use Theater\DispoFehler;
use Theater\Persistence\Db;

/**
 * Probe/Raum/Person/Sprache lookups formerly half of DispositionSupport.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
final class DispositionLookups
{
    /**
     * @return array<string, mixed>|null
     */
    public function raum(PDO $d, int|string $i): ?array
    {
        return (new Db())->one($d, 'SELECT * FROM room WHERE id=?', [$i]);
    }

    /**
     * @return array<string, mixed>
     */
    public function termin(PDO $d, int|string $i): array
    {
        $x = (new Db())->one($d, 'SELECT * FROM rehearsal WHERE id=?', [$i]);
        if (!$x) {
            throw new DispoFehler('Probe nicht gefunden.');
        }

        return $x;
    }

    /**
     * @param array<string, mixed> $x
     */
    public function sprache(PDO $d, array $x): mixed
    {
        if ($x['language'] != '') {
            return $x['language'];
        }

        $row = (new Db())->one($d, 'SELECT language FROM production WHERE id=?', [$x['production']]);

        return $row['language'] ?? null;
    }

    public function personName(PDO $d, int|string $i): mixed
    {
        $row = (new Db())->one($d, 'SELECT name FROM person WHERE id=?', [$i]);

        return $row['name'] ?? null;
    }

    /**
     * Whether person+role has Sprachfreigabe for the given Probensprache.
     */
    public function hatSprachfreigabe(PDO $d, int|string $person, int|string $role, mixed $lang): bool
    {
        return (bool) (new Db())->one(
            $d,
            'SELECT 1 FROM qual WHERE person=? AND role=? AND lang=?',
            [$person, $role, $lang],
        );
    }
}
