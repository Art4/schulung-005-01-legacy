<?php

declare(strict_types=1);

namespace Theater\Http;

use Theater\Disposition\DispositionKalender;
use PDO;
use Theater\Persistence\Db;

/**
 * HTTP front formerly inlined in {@see dispatch()} in index.php.
 *
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.StaticAccess")
 */
final class AppFront
{
    public function dispatch(Request $request): Response
    {
        $path = $request->path();
        $method = $request->method();
        $rejected = $this->rejectBadRoute($path, $method);
        if ($rejected instanceof \Theater\Http\Response) {
            return $rejected;
        }
        if ($path === '/') {
            return Response::redirect('/brett');
        }

        $helpers = new ViewHelpers();
        /** @var string $dayRaw */
        $dayRaw = $helpers->val($request->query(), 'day');
        $day = (new DispositionKalender())->kalender($dayRaw);
        /** @var int|float|string $idRaw */
        $idRaw = $helpers->val($request->query(), 'id');
        $id = (int) $idRaw;
        if ($path === '/brett') {
            return $this->brett($day);
        }

        $d = (new Db())->theaterDb();
        if ($path === '/raumplan') {
            return (new RaumplanController(new RaumplanService($d)))($request);
        }
        if ($path === '/aenderungen') {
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
        if ($method !== 'GET' && ($method !== 'POST' || !in_array($path, ['/disposition', '/besetzung'], true))) {
            $allow = in_array($path, ['/disposition', '/besetzung'], true) ? 'GET, POST' : 'GET';

            return new Response('Methode nicht erlaubt.', 405, ['Allow' => $allow]);
        }

        return null;
    }

    private function brett(string $day): Response
    {
        $helpers = new ViewHelpers();
        $html = $helpers->renderTemplate(dirname(__DIR__, 3) . '/templates/brett.php', ['day' => $day]);
        /** @var string $page */
        $page = $helpers->seite('Schwarzes Brett', $html, $day);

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
        (new SessionBootstrap())->ensure();
        if ($path === '/disposition') {
            $controller = new DispositionController($d);
            if ($method === 'GET') {
                /** @var string $html */
                $html = $controller->listeAction($day, $id);

                return new Response($html);
            }

            return (new FormPostHandler())->handle($request, $d, $controller, 'listeAction', $path);
        }

        $controller = new BesetzungController($d);
        if ($method === 'GET') {
            /** @var string $html */
            $html = $controller->indexAction($day, $id);

            return new Response($html);
        }

        return (new FormPostHandler())->handle($request, $d, $controller, 'indexAction', $path);
    }
}
