<?php

use Theater\Disposition\DispositionHelpers;
use Theater\Disposition\DispositionLifecycle;
use Theater\Disposition\DispositionPausen;
use Theater\Disposition\DispositionSupport;
use Theater\Rehearsal\RehearsalGuard;

/**
 * @param mixed $u
 */
function z(mixed $t, $u = '00:00'): int
{
    return (new DispositionSupport())->z((string) $t, (string) $u);
}

function datum(mixed $t): bool
{
    return (new DispositionSupport())->datum($t);
}

function kalender(mixed $t): string
{
    return (new DispositionSupport())->kalender($t);
}

/**
 * @param array<string, mixed> $x
 *
 * @return array{0: int, 1: int}
 */
function band(array $x): array
{
    return (new DispositionSupport())->band($x);
}

function schnitt(int|float $a, int|float $b, int|float $c, int|float $d): bool
{
    return (new DispositionSupport())->schnitt($a, $b, $c, $d);
}

function zeitraum(mixed $t, mixed $s, mixed $e): void
{
    (new DispositionSupport())->zeitraum($t, $s, $e);
}

/**
 * @return array<string, mixed>|null
 */
function raum(PDO $d, int|string $i): ?array
{
    return (new DispositionSupport())->raum($d, $i);
}

/**
 * @return array<string, mixed>
 */
function termin(PDO $d, int|string $i): array
{
    return (new DispositionSupport())->termin($d, $i);
}

/**
 * @param array<string, mixed> $x
 */
function sprache(PDO $d, array $x): mixed
{
    return (new DispositionSupport())->sprache($d, $x);
}

/**
 * @param array<string, mixed> $s
 *
 * @return list<int|string>
 */
function aufruf(PDO $d, array $s): array
{
    return (new DispositionHelpers())->aufruf($d, $s);
}

/**
 * @param array<string, mixed> $r
 *
 * @return list<array{0: mixed, 1: int|float, 2: int|float, 3: mixed, 4: mixed, 5: mixed, 6: string}>
 */
function nummern(PDO $d, array $r): array
{
    return (new DispositionHelpers())->nummern($d, $r);
}

/**
 * @param array<string, mixed> $r
 */
function freigabe(PDO $d, array $r, string $note): void
{
    (new DispositionLifecycle())->freigabe($d, $r, $note);
}

function personName(PDO $d, int|string $i): mixed
{
    return (new DispositionSupport())->personName($d, $i);
}

/**
 * @param array<string, mixed> $r
 */
function raus(PDO $d, array $r, string $grund): void
{
    (new DispositionLifecycle())->raus($d, $r, $grund);
}

/**
 * @param array<string, mixed> $r
 * @param array<string, mixed> $s
 */
function np(array $r, array $s): int
{
    return (new DispositionHelpers())->np($r, $s);
}

/**
 * @param array<string, mixed> $r
 *
 * @return list<array<string, mixed>>
 */
function pruef(PDO $d, array $r, mixed $ok = 0): array
{
    return (new RehearsalGuard())->assertAllowed($d, $r, (int) $ok);
}

/**
 * @return list<string>
 */
function pausen(PDO $d, string $day): array
{
    return (new DispositionPausen())->pausen($d, $day);
}
