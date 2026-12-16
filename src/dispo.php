<?php

function z($t, $u = '00:00')
{
    return (new DispositionSupport())->z($t, $u);
}

function datum($t)
{
    return (new DispositionSupport())->datum($t);
}

function kalender($t)
{
    return (new DispositionSupport())->kalender($t);
}

function band($x)
{
    return (new DispositionSupport())->band($x);
}

function schnitt($a, $b, $c, $d)
{
    return (new DispositionSupport())->schnitt($a, $b, $c, $d);
}

function zeitraum($t, $s, $e)
{
    (new DispositionSupport())->zeitraum($t, $s, $e);
}

function raum($d, $i)
{
    return (new DispositionSupport())->raum($d, $i);
}

function termin($d, $i)
{
    return (new DispositionSupport())->termin($d, $i);
}

function sprache($d, $x)
{
    return (new DispositionSupport())->sprache($d, $x);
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
    (new DispositionLifecycle())->freigabe($d, $r, $note);
}

function personName($d, $i)
{
    return (new DispositionSupport())->personName($d, $i);
}

function raus($d, $r, $grund)
{
    (new DispositionLifecycle())->raus($d, $r, $grund);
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
    return (new DispositionPausen())->pausen($d, $day);
}

require_once __DIR__ . '/DispositionSupport.php';
require_once __DIR__ . '/DispositionLifecycle.php';
require_once __DIR__ . '/DispositionHelpers.php';
require_once __DIR__ . '/DispositionPausen.php';
require_once __DIR__ . '/DispositionWahl.php';
require_once __DIR__ . '/DispositionFreeze.php';
