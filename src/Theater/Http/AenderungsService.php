<?php

declare(strict_types=1);

namespace Theater\Http;

use PDO;
use PDOStatement;

/**
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
final readonly class AenderungsService
{
    public function __construct(
        private PDO $db,
    )
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function letzteAenderungen(): array
    {
        /** @var PDOStatement $statement */
        $statement = $this->db->query(
            'SELECT j.stamp,r.title,j.note FROM journal j JOIN rehearsal r ON r.id=j.rehearsal ORDER BY j.id DESC',
        );
        /** @var list<array<string, mixed>> $rows */
        $rows = $statement->fetchAll();

        return $rows;
    }
}
