<?php

declare(strict_types=1);

use Theater\DispoFehler;
use Theater\Http\Request;
use Theater\Http\Response;

/**
 * HTTP front formerly inlined in {@see dispatch()} in index.php.
 * Transitional beside {@see DispositionController} until the edge sits under Theater\.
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

        $day = kalender(val($request->query(), 'day'));
        $id = (int) val($request->query(), 'id');
        if ($path == '/brett') {
            return $this->brett($day);
        }

        $d = theaterDb();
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
        require __DIR__ . '/brett.php';

        return new Response(seite('Schwarzes Brett', ob_get_clean(), $day));
    }

    /**
     * @param PDO $d
     */
    private function dispositionOrBesetzung(
        Request $request,
        PDO $d,
        string $path,
        string $method,
        string $day,
        int $id,
    ): Response {
        $this->ensureSession();
        $controller = $path == '/disposition' ? new DispositionController($d) : new BesetzungController($d);
        $show = $path == '/disposition' ? 'listeAction' : 'indexAction';
        if ($method == 'GET') {
            return new Response($controller->$show($day, $id));
        }

        return $this->handleWrite($request, $d, $controller, $show, $path);
    }

    private function ensureSession(): void
    {
        $sessions = theaterFile() . '.sessions';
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
     * @param object $controller
     */
    private function handleWrite(Request $request, PDO $d, object $controller, string $show, string $path): Response
    {
        $form = $request->form();
        if (!hash_equals($_SESSION['token'], val($form, 'token'))) {
            return new Response('Formular erneut öffnen und absenden.', 403);
        }
        $op = val($form, 'op');
        $actions = $path == '/disposition' ? $this->dispositionActions() : $this->besetzungActions();
        if (!isset($actions[$op])) {
            return new Response('Unbekannter Vorgang.', 400);
        }
        $action = $actions[$op];
        $returnDay = kalender(val($form, 'return_day'));
        try {
            $id = schreibe($d, function () use ($controller, $action, $form) {
                return $controller->$action($form);
            });
        } catch (DispoFehler $e) {
            return new Response($controller->$show($returnDay, (int) val($form, 'id'), $e->getMessage()), 422);
        }
        if ($path == '/disposition' && $id) {
            $returnDay = termin($d, $id)['day'];
        }

        return Response::redirect(linkTo($path, $returnDay, $id));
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
