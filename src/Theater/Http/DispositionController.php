<?php

declare(strict_types=1);

namespace Theater\Http;

use PDO;
use Theater\Board\DayBoard;
use Theater\Disposition\DispositionList;
use Theater\Disposition\DispositionWahl;
use Theater\Rehearsal\RehearsalCall;
use Theater\Rehearsal\RehearsalScheduler;

/**
 * Disposition HTTP edge formerly in {@see mvc.php}.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
class DispositionController
{
    /** @var PDO */
    public $d;

    /**
     * @param PDO $d
     */
    public function __construct($d)
    {
        $this->d = $d;
    }

    /**
     * @param string $day
     * @param int|float|string $id
     * @param string $meldung
     *
     * @return string
     *
     * @SuppressWarnings("PHPMD.UnusedFormalParameter")
     */
    public function listeAction($day, $id, $meldung = '')
    {
        $d = $this->d;
        /** @var int|float|string $id */
        extract((new DispositionList())->load($d, $day, (int) $id), EXTR_SKIP);
        ob_start();
        require dirname(__DIR__, 3) . '/templates/dispo-view.php';
        /** @var string $html */
        $html = ob_get_clean();

        return (new ViewHelpers())->seite('Disposition', $html, $day);
    }

    /**
     * @param array<string, mixed> $a
     *
     * @return int
     */
    public function terminAction($a)
    {
        return (new RehearsalScheduler())->apply($this->d, $a);
    }

    /**
     * @param string $table
     * @param mixed $val
     *
     * @return int|null
     */
    public function wahl($table, $val)
    {
        return (new DispositionWahl())->wahl($this->d, $table, $val);
    }

    /**
     * @param array<string, mixed> $a
     *
     * @return int
     */
    public function aufrufAction($a)
    {
        return (new RehearsalCall())->apply($this->d, $a);
    }

    /**
     * @param array<string, mixed> $a
     *
     * @return int
     */
    public function tagAction($a)
    {
        return (new DayBoard())->apply($this->d, $a);
    }
}
