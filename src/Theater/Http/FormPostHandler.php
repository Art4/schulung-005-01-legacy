<?php

declare(strict_types=1);

namespace Theater\Http;

use Theater\Disposition\DispositionKalender;
use Theater\Disposition\DispositionLookups;
use PDO;
use Theater\DispoFehler;
use Theater\Persistence\Db;

/**
 * Disposition / Besetzung POST write path formerly private on {@see AppFront}.
 *
 * @SuppressWarnings("PHPMD.CouplingBetweenObjects")
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.StaticAccess")
 * @SuppressWarnings("PHPMD.Superglobals")
 */
final class FormPostHandler
{
    /**
     * @param DispositionController|BesetzungController $controller
     */
    public function handle(
        Request $request,
        PDO $db,
        DispositionController|BesetzungController $controller,
        string $show,
        string $path,
    ): Response {
        $form = $request->form();
        $helpers = new ViewHelpers();
        /** @var string $sessionToken */
        $sessionToken = $_SESSION['token'];
        /** @var string $formToken */
        $formToken = $helpers->val($form, 'token');
        if (!hash_equals($sessionToken, $formToken)) {
            return new Response('Formular erneut öffnen und absenden.', 403);
        }
        /** @var string $op */
        $op = $helpers->val($form, 'op');
        $actions = $path == '/disposition' ? $this->dispositionActions() : $this->besetzungActions();
        if (!isset($actions[$op])) {
            return new Response('Unbekannter Vorgang.', 400);
        }
        $action = $actions[$op];
        /** @var string $returnDayRaw */
        $returnDayRaw = $helpers->val($form, 'return_day');
        $returnDay = (new DispositionKalender())->kalender($returnDayRaw);
        try {
            $id = (new Db())->schreibe($db, function () use ($controller, $action, $form) {
                return $controller->$action($form);
            });
        } catch (DispoFehler $e) {
            /** @var int|float|string $formId */
            $formId = $helpers->val($form, 'id');
            /** @var string $html */
            $html = $controller->$show($returnDay, (int) $formId, $e->getMessage());

            return new Response($html, 422);
        }
        if ($path == '/disposition' && $id) {
            /** @var int|string $tid */
            $tid = $id;
            /** @var string $dayFromTermin */
            $dayFromTermin = (new DispositionLookups())->termin($db, $tid)['day'];
            $returnDay = $dayFromTermin;
        }

        /** @var string $location */
        $location = $helpers->linkTo($path, $returnDay, $id);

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
