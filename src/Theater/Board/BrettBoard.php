<?php

declare(strict_types=1);

namespace Theater\Board;

use SQLite3;
use SQLite3Result;
use SQLite3Stmt;
use Theater\Http\ViewHelpers;

/**
 * Schwarzes Brett query and Nachtrag status formerly inline in brett.php.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 */
final class BrettBoard
{
    /**
     * @return array{published: array<string, mixed>|false, rows: list<array<string, mixed>>}
     */
    public function load(string $dbPath, string $day): array
    {
        $cc = new SQLite3($dbPath, SQLITE3_OPEN_READONLY);
        $cc->busyTimeout(5000);
        /** @var SQLite3Stmt $dd */
        $dd = $cc->prepare("SELECT r.*,x.name AS xname,pp.start AS ab,pp.end AS bis,pp.room AS ort,t.name AS alter_ort
            FROM rehearsal r JOIN room x ON r.room=x.id LEFT JOIN published pp ON pp.rehearsal=r.id AND pp.day=:tag
            LEFT JOIN room t ON t.id=pp.room WHERE (r.day=:tag OR pp.day=:tag) AND (r.status<>'X' OR pp.day=:tag)
            ORDER BY coalesce(pp.start,r.start),r.id");
        $dd->bindValue(':tag', $day, SQLITE3_TEXT);
        /** @var SQLite3Result $set */
        $set = $dd->execute();
        /** @var SQLite3Stmt $aus */
        $aus = $cc->prepare('SELECT day FROM publication WHERE day=:tag');
        $aus->bindValue(':tag', $day, SQLITE3_TEXT);
        /** @var SQLite3Result $ausRes */
        $ausRes = $aus->execute();
        $published = $ausRes->fetchArray(SQLITE3_ASSOC);

        $rows = [];
        while ($rr = $set->fetchArray(SQLITE3_ASSOC)) {
            /** @var array<string, mixed> $rr */
            /** @var int|string|float $rid */
            $rid = $rr['id'];
            $rr['state'] = $this->nachtragStatus($rr, $published, $day);
            $rr['names'] = $rr['status'] != 'X' ? $this->bestellungNames($cc, (int) $rid) : '';
            $rows[] = $rr;
        }
        $set->finalize();
        $cc->close();

        return [
            'published' => $published,
            'rows' => $rows,
        ];
    }

    /**
     * @param array<string, mixed> $rr
     * @param array<string, mixed>|false $published
     */
    private function nachtragStatus(array $rr, array|false $published, string $day): string
    {
        $alt = $rr['ab'] !== null;
        if ($alt && $rr['status'] == 'X') {
            return 'Nachtrag · Abgesagt';
        }
        if ($published && $rr['status'] == 'B' && !$alt) {
            return 'Nachtrag · Neu';
        }
        if ($alt && $rr['status'] != 'X' && $this->weichtVomAushangAb($rr, $day)) {
            return 'Nachtrag · Geändert';
        }

        /** @var string $status */
        $status = $rr['status'];
        /** @var string $label */
        $label = $status == 'X' ? 'Abgesagt' : (new ViewHelpers())->statusText($status);

        return $label;
    }

    /**
     * @param array<string, mixed> $rr
     */
    private function weichtVomAushangAb(array $rr, string $day): bool
    {
        return $rr['start'] != $rr['ab'] || $rr['end'] != $rr['bis'] || $rr['room'] != $rr['ort'] || $rr['day'] != $day;
    }

    private function bestellungNames(SQLite3 $cc, int $rehearsalId): string
    {
        /** @var SQLite3Stmt $x */
        $x = $cc->prepare('SELECT DISTINCT p.name FROM slot s LEFT JOIN role r ON r.id=s.role
            LEFT JOIN cover c ON c.rehearsal=s.rehearsal AND c.role=s.role
            LEFT JOIN frozen_role fr ON fr.rehearsal=s.rehearsal AND fr.role=s.role
            LEFT JOIN frozen f ON f.rehearsal=s.rehearsal
            JOIN person p ON p.id=coalesce(s.person,c.person,CASE WHEN fr.role IS NULL THEN r.active END)
                OR (s.troupe IS NOT NULL AND ((f.rehearsal IS NOT NULL AND EXISTS (SELECT 1 FROM called a WHERE a.slot=s.id AND a.person=p.id))
                    OR (f.rehearsal IS NULL AND EXISTS (SELECT 1 FROM member m WHERE m.troupe=s.troupe AND m.person=p.id)
                    AND NOT EXISTS (SELECT 1 FROM exclusion e WHERE e.slot=s.id AND e.person=p.id))))
            WHERE s.rehearsal=:id AND s.recorded=0 ORDER BY p.name');
        $x->bindValue(':id', $rehearsalId, SQLITE3_INTEGER);
        /** @var SQLite3Result $res */
        $res = $x->execute();
        $ns = [];
        while ($n = $res->fetchArray(SQLITE3_NUM)) {
            /** @var string $name */
            $name = $n[0];
            $ns[] = $name;
        }
        $res->finalize();

        return implode(', ', $ns);
    }
}
