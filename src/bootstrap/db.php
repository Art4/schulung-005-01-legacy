<?php

function theaterFile(): string
{
    $file = getenv('THEATER_DB');

    return $file === false || $file === '' ? dirname(__DIR__, 2) . '/var/theater.sqlite' : $file;
}

function theaterDb(): PDO
{
    $d = new PDO('sqlite:' . theaterFile());
    $d->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $d->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $d->exec('PRAGMA foreign_keys=ON');
    $d->exec('PRAGMA busy_timeout=5000');

    return $d;
}

/**
 * @param list<mixed> $a
 */
function q(PDO $d, string $s, array $a = []): PDOStatement
{
    $o = $d->prepare($s);
    $o->execute($a);

    return $o;
}

/**
 * @param list<mixed> $a
 *
 * @return array<string, mixed>|null
 */
function one(PDO $d, string $s, array $a = []): ?array
{
    $row = q($d, $s, $a)->fetch();

    return $row === false ? null : $row;
}

/**
 * @template T
 *
 * @param callable(): T $f
 *
 * @return T
 */
function schreibe(PDO $d, callable $f): mixed
{
    $d->exec('BEGIN IMMEDIATE');
    try {
        $r = $f();
        $d->exec('COMMIT');

        return $r;
    } catch (Throwable $e) {
        $d->exec('ROLLBACK');
        throw $e;
    }
}
