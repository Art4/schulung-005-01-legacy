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
        extract((new BesetzungList())->load($d, $day, (int) $id), EXTR_SKIP);
        ob_start();
        require __DIR__ . '/casting-view.php';
        return seite('Besetzung', ob_get_clean(), $day);
    }

    public function wechselAction($a)
    {
        return (new CastChange())->apply($this->d, $this->orm, $a);
    }
}
