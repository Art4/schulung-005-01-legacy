<?php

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
        $rows = q($d, 'SELECT r.*,x.name AS room_name FROM rehearsal r JOIN room x ON x.id=r.room WHERE r.day=? ORDER BY r.start,r.id', [$day])->fetchAll();
        $row = $id ? one($d, 'SELECT * FROM rehearsal WHERE id=?', [$id]) : null;
        $people = q($d, 'SELECT id,name FROM person ORDER BY name')->fetchAll();
        $rooms = q($d, 'SELECT id,name FROM room ORDER BY id')->fetchAll();
        $prod = q($d, 'SELECT id,name FROM production ORDER BY id')->fetchAll();
        $props = q($d, 'SELECT id,name FROM prop ORDER BY id')->fetchAll();
        $slots = $row ? q(
            $d,
            "SELECT s.*, coalesce(r.name,p.name,'Ensemble ' || s.troupe) AS label FROM slot s
            LEFT JOIN role r ON r.id=s.role LEFT JOIN person p ON p.id=s.person WHERE s.rehearsal=? ORDER BY s.id",
            [$row['id']],
        )->fetchAll() : [];
        $roles = $row ? q($d, 'SELECT id,name FROM role WHERE production=?', [$row['production']])->fetchAll() : [];
        $holds = q($d, 'SELECT DISTINCT g.rehearsal,g.person,p.name,r.title FROM guest_hold g JOIN person p ON p.id=g.person
            JOIN rehearsal r ON r.id=g.rehearsal WHERE r.day=? AND release IS NULL', [$day])->fetchAll();
        $warn = pausen($d, $day);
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
        if ($val === '') {
            return null;
        }
        $i = (int) $val;
        if (!one($this->d, "SELECT 1 FROM $table WHERE id=?", [$i])) {
            throw new DispoFehler('Auswahl nicht gefunden.');
        }
        return $i;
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
