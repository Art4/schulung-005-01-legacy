<?php

use Theater\Board\BrettBoard;

$board = (new BrettBoard())->load(theaterFile(), $day);
$published = $board['published'];
dayPicker('/brett', $day);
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
<del><?= h($rr['ab']) ?>–<?= h($rr['bis']) ?></del><br>
<?php endif; ?>
<?php if ($rr['status'] != 'X'): if ($rr['day'] != $day) {
    echo h($rr['day']) . ' ';
} ?>
<?= h($rr['start']) ?>–<?= h($rr['end']) ?>
<?php endif; ?>
</td>
<td><a href="<?= h(linkTo('/disposition', $rr['day'], $rr['id'])) ?>#termin"><?= h($rr['title']) ?></a></td>
<td><?php if ($alt && $rr['room'] != $rr['ort']): ?><del><?= h($rr['alter_ort']) ?></del><br><?php endif; ?><?= h($rr['xname']) ?></td>
<td><?= h($rr['names']) ?></td><td><?= h($state) ?></td></tr>
<?php } ?>
</tbody></table></div>
</section>
