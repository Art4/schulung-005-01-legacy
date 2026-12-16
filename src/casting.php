<?php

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
