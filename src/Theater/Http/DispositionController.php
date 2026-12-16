<?php

declare(strict_types=1);

namespace Theater\Http;

use PDO;
use Theater\Board\DayBoard;
use Theater\Disposition\DispositionList;
use Theater\Rehearsal\RehearsalCall;
use Theater\Rehearsal\RehearsalScheduler;

/**
 * Disposition HTTP edge formerly in {@see mvc.php}.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
class DispositionController
{
    public function __construct(private readonly PDO $d) {}

    /**
     * @param string $day
     * @param int|float|string $id
     * @param string $meldung
     *
     * @return string
     */
    public function listeAction($day, $id, $meldung = '')
    {
        $helpers = new ViewHelpers();
        $view = (new DispositionList())->load($this->d, $day, (int) $id);
        $html = $helpers->renderTemplate(
            dirname(__DIR__, 3) . '/templates/dispo-view.php',
            array_merge($view, ['day' => $day, 'meldung' => $meldung]),
        );

        return $helpers->seite('Disposition', $html, $day);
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
