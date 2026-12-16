<?php

declare(strict_types=1);

namespace Theater\Disposition;

use PDO;
use Theater\Persistence\Db;

/**
 * Absage and journal Freigabe formerly procedural in dispo.php.
 * Transitional module beside {@see DispositionHelpers} until the disposition edge is fully under Theater\.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
final class DispositionLifecycle
{
    /**
     * @param array<string, mixed> $r
     */
    public function freigabe(PDO $d, array $r, string $note): void
    {
        (new Db())->q($d, 'INSERT INTO journal(rehearsal,note) VALUES (?,?)', [$r['id'], $note]);
    }

    /**
     * @param array<string, mixed> $r
     */
    public function raus(PDO $d, array $r, string $grund): void
    {
        $this->absageStatusSetzen($d, $r);
        $this->gastHoldsAusBestaetigterProbe($d, $r);
        $this->coverUndRollenEinfrieren($d, $r);
        $this->freigabe($d, $r, $grund);
    }

    /**
     * @param array<string, mixed> $r
     */
    private function absageStatusSetzen(PDO $d, array $r): void
    {
        (new Db())->q($d, "UPDATE rehearsal SET previous_status=status,status='X' WHERE id=?", [$r['id']]);
    }

    /**
     * @param array<string, mixed> $r
     */
    private function gastHoldsAusBestaetigterProbe(PDO $d, array $r): void
    {
        if ($r['status'] != 'B') {
            return;
        }
        foreach ((new DispositionHelpers())->nummern($d, $r) as $o) {
            if ((new Db())->one($d, 'SELECT guest FROM person WHERE id=? AND guest=1', [$o[0]])) {
                (new Db())->q(
                    $d,
                    'INSERT INTO guest_hold(rehearsal,person,a,b) VALUES (?,?,?,?)
                ON CONFLICT(rehearsal,person,a,b) DO UPDATE SET release=NULL',
                    [$r['id'], $o[0], $o[1], $o[2]],
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $r
     */
    private function coverUndRollenEinfrieren(PDO $d, array $r): void
    {
        (new Db())->q($d, 'INSERT OR IGNORE INTO cover SELECT DISTINCT s.rehearsal,s.role,rr.active FROM slot s
        JOIN role rr ON rr.id=s.role WHERE s.rehearsal=? AND rr.active IS NOT NULL AND NOT EXISTS
        (SELECT 1 FROM frozen_role f WHERE f.rehearsal=s.rehearsal AND f.role=s.role)', [$r['id']]);
        (new Db())->q(
            $d,
            'INSERT OR IGNORE INTO frozen_role SELECT DISTINCT rehearsal,role FROM slot WHERE rehearsal=? AND role IS NOT NULL',
            [$r['id']],
        );
    }
}
