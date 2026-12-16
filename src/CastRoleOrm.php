<?php

declare(strict_types=1);

use Theater\DispoFehler;

/**
 * Rolle persistence formerly inlined in casting.php beside BesetzungController.
 * Transitional beside {@see CastChange} until casting sits under Theater\.
 */
class Rolle
{
    public $id;
    public $production;
    public $name;
    public $tag;
    public $active;
    public $alternate;
}

class MiniOrm
{
    public $db;

    public function __construct($db)
    {
        $this->db = $db;
    }

    public function rolle($i)
    {
        $row = one($this->db, 'SELECT * FROM role WHERE id=?', [$i]);
        if (!$row) {
            throw new DispoFehler('Rolle nicht gefunden.');
        }
        $r = new Rolle();
        foreach ($row as $k => $v) {
            $r->$k = $v;
        }

        return $r;
    }

    public function save($r)
    {
        q($this->db, 'UPDATE role SET active=?,alternate=? WHERE id=?', [$r->active, $r->alternate, $r->id]);
    }
}
