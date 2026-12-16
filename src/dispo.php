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
    return [z($x['day'], $x['start']), z($x['day'], $x['end']) + ($x['end'] < $x['start'] ? 1440 : 0)];
}

function schnitt($a, $b, $c, $d)
{
    return $a < $d && $c < $b;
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
    if (one($d, 'SELECT 1 FROM frozen WHERE rehearsal=?', [$s['rehearsal']])) {
        return q($d, 'SELECT person FROM called WHERE slot=?', [$s['id']])->fetchAll(PDO::FETCH_COLUMN);
    }
    return q(
        $d,
        'SELECT person FROM member WHERE troupe=? AND person NOT IN (SELECT person FROM exclusion WHERE slot=?)',
        [$s['troupe'], $s['id']],
    )->fetchAll(PDO::FETCH_COLUMN);
}

function nummern($d, $r)
{
    $p = band($r);
    $l = [];
    $m = [];
    $sx = q(
        $d,
        'SELECT s.*, coalesce(c.person, CASE WHEN NOT EXISTS (
            SELECT 1 FROM frozen_role f WHERE f.rehearsal=s.rehearsal AND f.role=s.role) THEN rr.active END) AS cast FROM slot s LEFT JOIN role rr ON rr.id=s.role
        LEFT JOIN cover c ON c.role=s.role AND c.rehearsal=s.rehearsal WHERE s.rehearsal=? ORDER BY s.id',
        [$r['id']],
    );
    $lng = sprache($d, $r);
    while ($s = $sx->fetch()) {
        if ($s['recorded']) {
            continue;
        }
        $ar = $s['troupe'] ? aufruf($d, $s) : [$s['role'] ? $s['cast'] : $s['person']];
        $a = $p[0];
        $b = $p[1];
        if ($r['order_fixed'] && $s['a'] !== null && $s['b'] !== null) {
            $a += $s['a'];
            $b = $p[0] + $s['b'];
            if ($a < $p[0] || $a >= $b || $b > $p[1]) {
                throw new DispoFehler('Ein Bestellfenster liegt außerhalb der Probe.');
            }
        }
        foreach ($ar as $n) {
            if (!$n) {
                continue;
            }
            $l[] = [$n, $a, $b, $s['costume'], $s['role'], $s['scene'], 'R'];
            if ($s['role']) {
                $k = $n . '/' . $s['role'];
                if (!isset($m[$k]) || $a < $m[$k][1]) {
                    $v = one(
                        $d,
                        'SELECT mask FROM qual WHERE role=? AND person=? AND lang=?',
                        [$s['role'], $n, $lng],
                    );
                    $m[$k] = [$n, $a, $v ? $v['mask'] : 0];
                }
            }
        }
    }

    foreach ($m as $y) {
        if ($y[2]) {
            $l[] = [$y[0], $y[1] - $y[2], $y[1], 0, null, '', 'M'];
        }
    }
    $tech = [$r['cues'] ? $r['insp'] : null, ($r['stunt'] && $r['full_run']) ? $r['stunt_coord'] : null];
    foreach (array_unique(array_filter($tech)) as $v) {
        $l[] = [$v, $p[0], $p[1], 0, null, '', 'R'];
    }
    return $l;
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
    return $r['kind'] == 'T' ? (($r['fog'] && $s['studio']) ? 30 : 15) : 0;
}

function pruef($d, $r, $ok = 0)
{
    return (new RehearsalGuard())->assertAllowed($d, $r, (int) $ok);
}

function pausen($d, $day)
{
    $k = [];
    foreach (q($d, "SELECT * FROM rehearsal WHERE status='B' AND day BETWEEN date(?,'-1 day') AND date(?,'+1 day')", [$day, $day]) as $r) {
        foreach (nummern($d, $r) as $o) {
            if ($o[2] <= z($day) || $o[1] >= z($day) + 1440) {
                continue;
            }
            if ($o[6] == 'R') {
                $k[$o[0]]['r'][$r['id']][] = [$o[1], $o[2]];
            } else {
                $k[$o[0]]['m'][] = [$o[1], $o[2]];
            }
        }
    }
    $rtn = [];
    foreach ($k as $i => $ds) {
        $m = $ds['m'] ?? [];
        foreach (q(
            $d,
            "SELECT * FROM auxiliary WHERE person=? AND day BETWEEN date(?,'-1 day') AND ?",
            [$i, $day, $day],
        ) as $row) {
            $m[] = band($row);
        }
        sort($m);
        $p = [];
        foreach ($ds['r'] ?? [] as $bs) {
            $p[] = [min(array_column($bs, 0)), max(array_column($bs, 1))];
        }
        sort($p);
        for ($u = 1; $u < count($p); $u++) {
            $a = $p[$u - 1][1];
            $b = $p[$u][0];
            $size = 0;
            foreach ($m as $t) {
                if ($t[0] < $b && $t[1] > $a) {
                    $size = max($size, $t[0] - $a);
                    $a = max($a, $t[1]);
                }
            }
            if (max($size, $b - $a) < 30) {
                $rtn[] = personName($d, $i) . ' hat vor ' . gmdate('H:i', $b * 60) . ' keine durchgehende Pause von 30 Minuten.';
            }
        }
    }
    return $rtn;
}
