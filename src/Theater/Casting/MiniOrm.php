<?php

declare(strict_types=1);

namespace Theater\Casting;

use Theater\DispoFehler;
use Theater\Persistence\Db;

/**
 * Rolle persistence formerly inlined in casting.php beside BesetzungController.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
class MiniOrm
{
    /** @var mixed */
    public $db;

    /**
     * @param mixed $db
     */
    public function __construct($db)
    {
        $this->db = $db;
    }

    /**
     * @param mixed $i
     */
    public function rolle($i): Rolle
    {
        /** @var \PDO $db */
        $db = $this->db;
        $row = (new Db())->one($db, 'SELECT * FROM role WHERE id=?', [$i]);
        if (!$row) {
            throw new DispoFehler('Rolle nicht gefunden.');
        }
        $r = new Rolle();
        foreach ($row as $k => $v) {
            $r->$k = $v;
        }

        return $r;
    }

    /**
     * @param Rolle $r
     */
    public function save($r): void
    {
        /** @var \PDO $db */
        $db = $this->db;
        (new Db())->q($db, 'UPDATE role SET active=?,alternate=? WHERE id=?', [$r->active, $r->alternate, $r->id]);
    }
}
