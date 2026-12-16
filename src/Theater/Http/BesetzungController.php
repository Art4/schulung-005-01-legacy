<?php

declare(strict_types=1);

namespace Theater\Http;

use PDO;
use Theater\Casting\BesetzungList;
use Theater\Casting\CastChange;
use Theater\Casting\MiniOrm;

/**
 * Besetzung HTTP edge formerly in {@see casting.php}.
 *
 * @SuppressWarnings("PHPMD.ShortVariable")
 */
class BesetzungController
{
    private readonly MiniOrm $orm;

    public function __construct(private readonly PDO $d)
    {
        $this->orm = new MiniOrm($d);
    }

    /**
     * @param string $day
     * @param int|float|string $id
     * @param string $meldung
     *
     * @return string
     */
    public function indexAction($day, $id, $meldung = '')
    {
        $helpers = new ViewHelpers();
        $view = (new BesetzungList())->load($this->d, $day, (int) $id);
        $html = $helpers->renderTemplate(
            dirname(__DIR__, 3) . '/templates/casting-view.php',
            array_merge($view, ['day' => $day, 'meldung' => $meldung]),
        );

        return $helpers->seite('Besetzung', $html, $day);
    }

    /**
     * @param array<string, mixed> $a
     *
     * @return int
     */
    public function wechselAction($a)
    {
        return (new CastChange())->apply($this->d, $this->orm, $a);
    }
}
