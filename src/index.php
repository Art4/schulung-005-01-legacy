<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Theater\Http\Request;

require_once __DIR__ . '/http.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/dispo.php';
require_once __DIR__ . '/RehearsalTransition.php';
require_once __DIR__ . '/RehearsalClash.php';
require_once __DIR__ . '/DispositionPersonConstraints.php';
require_once __DIR__ . '/RehearsalGuard.php';
require_once __DIR__ . '/RehearsalScheduler.php';
require_once __DIR__ . '/RehearsalCall.php';
require_once __DIR__ . '/DayBoard.php';
require_once __DIR__ . '/DispositionList.php';
require_once __DIR__ . '/BrettBoard.php';
require_once __DIR__ . '/CastRoleOrm.php';
require_once __DIR__ . '/CastChange.php';
require_once __DIR__ . '/BesetzungList.php';
require_once __DIR__ . '/mvc.php';
require_once __DIR__ . '/casting.php';
require_once __DIR__ . '/modern.php';
require_once __DIR__ . '/AppFront.php';

if (!function_exists('dispatch')) {
    function dispatch(Request $request)
    {
        return (new AppFront())->dispatch($request);
    }
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === realpath(__FILE__)) {
    $request = new Request($_SERVER['REQUEST_URI'] ?? '/', $_SERVER['REQUEST_METHOD'] ?? 'GET', $_GET, $_POST);
    $buffer = ob_get_level();
    try {
        dispatch($request)->send();
    } catch (Throwable $e) {
        while (ob_get_level() > $buffer) {
            ob_end_clean();
        }
        error_log((string) $e);
        (new Response('Die Anwendung konnte diese Anfrage nicht verarbeiten.', 500))->send();
    }
}
