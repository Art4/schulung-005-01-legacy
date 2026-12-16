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
    /** @var PDO */
    public $d;

    /** @var MiniOrm */
    public $orm;

    /**
     * @param PDO $d
     */
    public function __construct($d)
    {
        $this->d = $d;
        $this->orm = new MiniOrm($d);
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
    public function indexAction($day, $id, $meldung = '')
    {
        $d = $this->d;
        /** @var int|float|string $id */
        extract((new BesetzungList())->load($d, $day, (int) $id), EXTR_SKIP);
        ob_start();
        require dirname(__DIR__, 3) . '/templates/casting-view.php';
        /** @var string $html */
        $html = ob_get_clean();

        return (new ViewHelpers())->seite('Besetzung', $html, $day);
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
