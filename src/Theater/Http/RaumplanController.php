<?php

declare(strict_types=1);

namespace Theater\Http;

use Theater\Disposition\DispositionSupport;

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
        $day = (new DispositionSupport())->kalender(val($request->query(), 'day'));
        $rows = $this->service->belegungAm($day);
        ob_start();
        dayPicker('/raumplan', $day);
        ?>
<section><h2>Bestätigte Proben am <?= h($day) ?></h2>
<div class="scroll"><table>
<thead><tr><th>Raum</th><th>Zeit</th><th>Probe</th></tr></thead>
<tbody><?php foreach ($rows as $row):
    /** @var array{room: string, day: string, start: string, end: string, title: string} $row */
    ?>
<tr><td><?= h($row['room']) ?></td>
<td><?= h($row['day'] === $day ? $row['start'] : 'seit ' . $row['start'] . ' am Vortag') ?>–<?= h($row['end']) ?></td>
<td><?= h($row['title']) ?></td></tr>
<?php endforeach; ?></tbody>
</table></div></section>
        <?php
        /** @var string $html */
        $html = ob_get_clean();
        /** @var string $page */
        $page = seite('Raumplan', $html, $day);

        return new Response($page);
    }
}
