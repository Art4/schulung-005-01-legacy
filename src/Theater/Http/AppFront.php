<?php

declare(strict_types=1);

namespace Theater\Http;

use PDO;
use RuntimeException;
use Theater\DispoFehler;
use Theater\Disposition\DispositionSupport;
use Theater\Persistence\Db;

/**
 * HTTP front formerly inlined in {@see dispatch()} in index.php.
 *
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 * @SuppressWarnings("PHPMD.ExcessiveClassComplexity")
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.StaticAccess")
 * @SuppressWarnings("PHPMD.ErrorControlOperator")
 */
final class AppFront
{
    public function dispatch(Request $request): Response
    {
        $path = $request->path();
        $method = $request->method();
        $rejected = $this->rejectBadRoute($path, $method);
        if ($rejected !== null) {
            return $rejected;
        }
        if ($path == '/') {
            return Response::redirect('/brett');
        }

        /** @var string $dayRaw */
        $dayRaw = (new ViewHelpers())->val($request->query(), 'day');
        $day = (new DispositionSupport())->kalender($dayRaw);
        /** @var int|float|string $idRaw */
        $idRaw = (new ViewHelpers())->val($request->query(), 'id');
        $id = (int) $idRaw;
        if ($path == '/brett') {
            return $this->brett($day);
        }

        $d = (new Db())->theaterDb();
        if ($path == '/raumplan') {
            return (new RaumplanController(new RaumplanService($d)))($request);
        }
        if ($path == '/aenderungen') {
            return (new AenderungsController(new AenderungsService($d)))($request);
        }

        return $this->dispositionOrBesetzung($request, $d, $path, $method, $day, $id);
    }

    private function rejectBadRoute(string $path, string $method): ?Response
    {
        $paths = ['/', '/brett', '/disposition', '/besetzung', '/raumplan', '/aenderungen'];
        if (!in_array($path, $paths, true)) {
            return new Response('Seite nicht gefunden.', 404);
        }
        if ($method != 'GET' && ($method != 'POST' || !in_array($path, ['/disposition', '/besetzung'], true))) {
            $allow = in_array($path, ['/disposition', '/besetzung'], true) ? 'GET, POST' : 'GET';

            return new Response('Methode nicht erlaubt.', 405, ['Allow' => $allow]);
        }

        return null;
    }

    private function brett(string $day): Response
    {
        ob_start();
        require dirname(__DIR__, 3) . '/templates/brett.php';
        /** @var string $html */
        $html = ob_get_clean();
        /** @var string $page */
        $page = (new ViewHelpers())->seite('Schwarzes Brett', $html, $day);

        return new Response($page);
    }

    private function dispositionOrBesetzung(
        Request $request,
        PDO $d,
        string $path,
        string $method,
        string $day,
        int $id,
    ): Response {
        $this->ensureSession();
        if ($path == '/disposition') {
            $controller = new DispositionController($d);
            if ($method == 'GET') {
                /** @var string $html */
                $html = $controller->listeAction($day, $id);

                return new Response($html);
            }

            return $this->handleWrite($request, $d, $controller, 'listeAction', $path);
        }

        $controller = new BesetzungController($d);
        if ($method == 'GET') {
            /** @var string $html */
            $html = $controller->indexAction($day, $id);

            return new Response($html);
        }

        return $this->handleWrite($request, $d, $controller, 'indexAction', $path);
    }

    private function ensureSession(): void
    {
        $sessions = (new Db())->theaterFile() . '.sessions';
        if (!is_dir($sessions) && !@mkdir($sessions, 0700, true) && !is_dir($sessions)) {
            throw new RuntimeException('Sitzungsverzeichnis konnte nicht angelegt werden.');
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_save_path($sessions);
            session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => 1, 'cookie_samesite' => 'Strict']);
        }
        if (!isset($_SESSION['token'])) {
            $_SESSION['token'] = bin2hex(random_bytes(24));
        }
    }

    /**
     * @param DispositionController|BesetzungController $controller
     */
    private function handleWrite(
        Request $request,
        PDO $d,
        DispositionController|BesetzungController $controller,
        string $show,
        string $path,
    ): Response {
        $form = $request->form();
        /** @var string $sessionToken */
        $sessionToken = $_SESSION['token'];
        /** @var string $formToken */
        $formToken = (new ViewHelpers())->val($form, 'token');
        if (!hash_equals($sessionToken, $formToken)) {
            return new Response('Formular erneut öffnen und absenden.', 403);
        }
        /** @var string $op */
        $op = (new ViewHelpers())->val($form, 'op');
        $actions = $path == '/disposition' ? $this->dispositionActions() : $this->besetzungActions();
        if (!isset($actions[$op])) {
            return new Response('Unbekannter Vorgang.', 400);
        }
        $action = $actions[$op];
        /** @var string $returnDayRaw */
        $returnDayRaw = (new ViewHelpers())->val($form, 'return_day');
        $returnDay = (new DispositionSupport())->kalender($returnDayRaw);
        try {
            $id = (new Db())->schreibe($d, function () use ($controller, $action, $form) {
                return $controller->$action($form);
            });
        } catch (DispoFehler $e) {
            /** @var int|float|string $formId */
            $formId = (new ViewHelpers())->val($form, 'id');
            /** @var string $html */
            $html = $controller->$show($returnDay, (int) $formId, $e->getMessage());

            return new Response($html, 422);
        }
        if ($path == '/disposition' && $id) {
            /** @var int|string $tid */
            $tid = $id;
            /** @var string $dayFromTermin */
            $dayFromTermin = (new DispositionSupport())->termin($d, $tid)['day'];
            $returnDay = $dayFromTermin;
        }

        /** @var string $location */
        $location = (new ViewHelpers())->linkTo($path, $returnDay, $id);

        return Response::redirect($location);
    }

    /**
     * @return array<string, string>
     */
    private function dispositionActions(): array
    {
        return [
            'buchen' => 'terminAction', 'speichern' => 'terminAction', 'absagen' => 'terminAction', 'wieder' => 'terminAction',
            'einsatz' => 'aufrufAction', 'aufnahme' => 'aufrufAction', 'nachbestellen' => 'aufrufAction', 'gruppen_ausnahme' => 'aufrufAction',
            'aushang' => 'tagAction', 'zusatz' => 'tagAction', 'gast' => 'tagAction', 'mitglied' => 'tagAction',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function besetzungActions(): array
    {
        return ['abdeckung' => 'wechselAction', 'uebernehmen' => 'wechselAction', 'aufheben' => 'wechselAction'];
    }
}
