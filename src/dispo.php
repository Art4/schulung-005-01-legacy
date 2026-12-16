<?php

function z($t, $u = '00:00')
{
    return (int) (strtotime($t . ' ' . $u . ' UTC') / 60);
}

function datum($t)
{
    return is_string($t) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $t)
        && gmdate('Y-m-d', z($t) * 60) === $t;
}

function kalender($t)
{
    return datum($t) ? $t : '2026-11-16';
}

function band($x)
{
    return (new DispositionHelpers())->band($x);
}

function schnitt($a, $b, $c, $d)
{
    return (new DispositionHelpers())->schnitt($a, $b, $c, $d);
}

function zeitraum($t, $s, $e)
{
    if (!datum($t) || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $s)
        || !preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D', $e) || $s == $e) {
        throw new DispoFehler('Datum und Uhrzeiten prüfen. Beginn und Ende müssen verschieden sein.');
    }
}

function raum($d, $i)
{
    return one($d, 'SELECT * FROM room WHERE id=?', [$i]);
}

function termin($d, $i)
{
    $x = one($d, 'SELECT * FROM rehearsal WHERE id=?', [$i]);
    if (!$x) {
        throw new DispoFehler('Probe nicht gefunden.');
    }
    return $x;
}

function sprache($d, $x)
{
    if ($x['language'] != '') {
        return $x['language'];
    }
    return one($d, 'SELECT language FROM production WHERE id=?', [$x['production']])['language'];
}

function aufruf($d, $s)
{
    return (new DispositionHelpers())->aufruf($d, $s);
}

function nummern($d, $r)
{
    return (new DispositionHelpers())->nummern($d, $r);
}

function freigabe($d, $r, $note)
{
    q($d, 'INSERT INTO journal(rehearsal,note) VALUES (?,?)', [$r['id'], $note]);
}

function personName($d, $i)
{
    return one($d, 'SELECT name FROM person WHERE id=?', [$i])['name'];
}

function raus($d, $r, $grund)
{
    q($d, "UPDATE rehearsal SET previous_status=status,status='X' WHERE id=?", [$r['id']]);
    if ($r['status'] == 'B') {
        foreach (nummern($d, $r) as $o) {
            if (one($d, 'SELECT guest FROM person WHERE id=? AND guest=1', [$o[0]])) {
                q(
                    $d,
                    'INSERT INTO guest_hold(rehearsal,person,a,b) VALUES (?,?,?,?)
                    ON CONFLICT(rehearsal,person,a,b) DO UPDATE SET release=NULL',
                    [$r['id'], $o[0], $o[1], $o[2]],
                );
            }
        }
    }
    q($d, 'INSERT OR IGNORE INTO cover SELECT DISTINCT s.rehearsal,s.role,rr.active FROM slot s
        JOIN role rr ON rr.id=s.role WHERE s.rehearsal=? AND rr.active IS NOT NULL AND NOT EXISTS
        (SELECT 1 FROM frozen_role f WHERE f.rehearsal=s.rehearsal AND f.role=s.role)', [$r['id']]);
    q(
        $d,
        'INSERT OR IGNORE INTO frozen_role SELECT DISTINCT rehearsal,role FROM slot WHERE rehearsal=? AND role IS NOT NULL',
        [$r['id']],
    );
    freigabe($d, $r, $grund);
}

function np($r, $s)
{
    return (new DispositionHelpers())->np($r, $s);
}

function pruef($d, $r, $ok = 0)
{
    return (new RehearsalGuard())->assertAllowed($d, $r, (int) $ok);
}

function pausen($d, $day)
{
    return (new DispositionHelpers())->pausen($d, $day);
}

require_once __DIR__ . '/DispositionHelpers.php';
