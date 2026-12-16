<?php

use Theater\Board\DayBoard;
use Theater\Disposition\DispositionList;
use Theater\Disposition\DispositionWahl;
use Theater\Rehearsal\RehearsalCall;
use Theater\Rehearsal\RehearsalScheduler;

class DispositionController
{
    public $d;

    public function __construct($d)
    {
        $this->d = $d;
    }

    public function listeAction($day, $id, $meldung = '')
    {
        $d = $this->d;
        extract((new DispositionList())->load($d, $day, (int) $id), EXTR_SKIP);
        ob_start();
        require __DIR__ . '/dispo-view.php';
        return seite('Disposition', ob_get_clean(), $day);
    }

    public function terminAction($a)
    {
        return (new RehearsalScheduler())->apply($this->d, $a);
    }

    public function wahl($table, $val)
    {
        return (new DispositionWahl())->wahl($this->d, $table, $val);
    }

    public function aufrufAction($a)
    {
        return (new RehearsalCall())->apply($this->d, $a);
    }

    public function tagAction($a)
    {
        return (new DayBoard())->apply($this->d, $a);
    }
}
