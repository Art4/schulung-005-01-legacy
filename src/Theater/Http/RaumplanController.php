<?php

declare(strict_types=1);

namespace Theater\Http;

use Theater\Disposition\DispositionKalender;

/**
 * @SuppressWarnings("PHPMD.UnusedLocalVariable")
 */
final class RaumplanController
{
    private RaumplanService $service;

    public function __construct(RaumplanService $service)
    {
        $this->service = $service;
    }

    public function __invoke(Request $request): Response
    {
        $day = (new DispositionKalender())->kalender((new ViewHelpers())->val($request->query(), 'day'));
        $rows = $this->service->belegungAm($day);
        ob_start();
        (new ViewHelpers())->dayPicker('/raumplan', $day);
        ?>
<section><h2>Bestätigte Proben am <?= (new ViewHelpers())->h($day) ?></h2>
<div class="scroll"><table>
<thead><tr><th>Raum</th><th>Zeit</th><th>Probe</th></tr></thead>
<tbody><?php foreach ($rows as $row):
    /** @var array{room: string, day: string, start: string, end: string, title: string} $row */
    ?>
<tr><td><?= (new ViewHelpers())->h($row['room']) ?></td>
<td><?= (new ViewHelpers())->h($row['day'] === $day ? $row['start'] : 'seit ' . $row['start'] . ' am Vortag') ?>–<?= (new ViewHelpers())->h($row['end']) ?></td>
<td><?= (new ViewHelpers())->h($row['title']) ?></td></tr>
<?php endforeach; ?></tbody>
</table></div></section>
        <?php
        /** @var string $html */
        $html = ob_get_clean();
        /** @var string $page */
        $page = (new ViewHelpers())->seite('Raumplan', $html, $day);

        return new Response($page);
    }
}
