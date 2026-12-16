<?php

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

class BesetzungController
{
    public $d;
    public $orm;

    public function __construct($d)
    {
        $this->d = $d;
        $this->orm = new MiniOrm($d);
    }

    public function indexAction($day, $id, $meldung = '')
    {
        $d = $this->d;
        $probe = $id ? one($d, 'SELECT * FROM rehearsal WHERE id=?', [$id]) : null;
        $roles = q($d, 'SELECT r.*,p.name AS prod,a.name AS erst,b.name AS zweit FROM role r JOIN production p ON p.id=r.production
            LEFT JOIN person a ON a.id=r.active LEFT JOIN person b ON b.id=r.alternate ORDER BY p.id,r.id')->fetchAll();
        ob_start();
        require __DIR__ . '/casting-view.php';
        return seite('Besetzung', ob_get_clean(), $day);
    }

    public function wechselAction($a)
    {
        return (new CastChange())->apply($this->d, $this->orm, $a);
    }
}
