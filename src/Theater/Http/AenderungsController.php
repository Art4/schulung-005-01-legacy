<?php

declare(strict_types=1);

namespace Theater\Http;

use Theater\Disposition\DispositionKalender;

final class AenderungsController
{
    private AenderungsService $service;

    public function __construct(AenderungsService $service)
    {
        $this->service = $service;
    }

    public function __invoke(Request $request): Response
    {
        $day = (new DispositionKalender())->kalender((new ViewHelpers())->val($request->query(), 'day'));
        $rows = $this->service->letzteAenderungen();
        ob_start();
        ?>
<section>
<?php if (!$rows): ?><p>Es wurden noch keine Änderungen protokolliert.</p><?php endif; ?>
<div class="scroll"><table>
<thead><tr><th>Zeitpunkt (UTC)</th><th>Probe</th><th>Änderung</th></tr></thead>
<tbody><?php foreach ($rows as $row):
    /** @var array{stamp: string, title: string, note: string} $row */
    ?>
<tr><td><?= (new ViewHelpers())->h($row['stamp']) ?></td><td><?= (new ViewHelpers())->h($row['title']) ?></td><td><?= (new ViewHelpers())->h($row['note']) ?></td></tr>
<?php endforeach; ?></tbody>
</table></div></section>
        <?php
        /** @var string $html */
        $html = ob_get_clean();
        /** @var string $page */
        $page = (new ViewHelpers())->seite('Änderungsprotokoll', $html, $day);

        return new Response($page);
    }
}
