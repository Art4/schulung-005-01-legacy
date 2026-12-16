<?php

use Theater\Board\BrettBoard;
use Theater\Persistence\Db;

$board = (new BrettBoard())->load((new Db())->theaterFile(), $day);
$published = $board['published'];
(new \Theater\Http\ViewHelpers())->dayPicker('/brett', $day);
if (!$published) { ?><p>Vorschau. Für diesen Tag wurde noch kein Plan ausgehängt.</p><?php } ?>
<section>
<div class="scroll"><table>
<thead><tr><th>Termin</th><th>Probe</th><th>Raum</th><th>Bestellung</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($board['rows'] as $rr) {
    $alt = $rr['ab'] !== null;
    $state = $rr['state'];
    ?>
<tr><td>
<?php if ($alt && $state != 'Bestätigt'): ?>
<del><?= (new \Theater\Http\ViewHelpers())->h($rr['ab']) ?>–<?= (new \Theater\Http\ViewHelpers())->h($rr['bis']) ?></del><br>
<?php endif; ?>
<?php if ($rr['status'] != 'X'): if ($rr['day'] != $day) {
    echo (new \Theater\Http\ViewHelpers())->h($rr['day']) . ' ';
} ?>
<?= (new \Theater\Http\ViewHelpers())->h($rr['start']) ?>–<?= (new \Theater\Http\ViewHelpers())->h($rr['end']) ?>
<?php endif; ?>
</td>
<td><a href="<?= (new \Theater\Http\ViewHelpers())->h((new \Theater\Http\ViewHelpers())->linkTo('/disposition', $rr['day'], $rr['id'])) ?>#termin"><?= (new \Theater\Http\ViewHelpers())->h($rr['title']) ?></a></td>
<td><?php if ($alt && $rr['room'] != $rr['ort']): ?><del><?= (new \Theater\Http\ViewHelpers())->h($rr['alter_ort']) ?></del><br><?php endif; ?><?= (new \Theater\Http\ViewHelpers())->h($rr['xname']) ?></td>
<td><?= (new \Theater\Http\ViewHelpers())->h($rr['names']) ?></td><td><?= (new \Theater\Http\ViewHelpers())->h($state) ?></td></tr>
<?php } ?>
</tbody></table></div>
</section>
