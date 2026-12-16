<?php

declare(strict_types=1);

namespace Theater\Http;

use PDO;
use PDOStatement;

/**
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
final class RaumplanService
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function belegungAm(string $day): array
    {
        /** @var PDOStatement $roomPlan */
        $roomPlan = $this->db->prepare(
            "SELECT x.name AS room,r.title,r.day,r.start,r.end,r.kind FROM rehearsal r JOIN room x ON r.room=x.id
            WHERE r.status='B' AND (r.day=? OR (r.day=date(?,'-1 day') AND r.end<r.start AND r.end<>'00:00'))
            ORDER BY x.name,r.day,r.start",
        );
        $roomPlan->execute([$day, $day]);
        /** @var list<array<string, mixed>> $rows */
        $rows = $roomPlan->fetchAll();

        return $rows;
    }
}
