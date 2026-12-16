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
     */
    public function listeAction($day, $id, $meldung = ''): string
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
     */
    public function terminAction($a): int
    {
        return (new RehearsalScheduler())->apply($this->d, $a);
    }

    /**
     * @param array<string, mixed> $a
     */
    public function aufrufAction($a): int
    {
        return (new RehearsalCall())->apply($this->d, $a);
    }

    /**
     * @param array<string, mixed> $a
     */
    public function tagAction($a): int
    {
        return (new DayBoard())->apply($this->d, $a);
    }
}
