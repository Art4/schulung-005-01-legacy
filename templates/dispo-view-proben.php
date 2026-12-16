<?php
(new \Theater\Http\ViewHelpers())->dayPicker('/disposition', $day); ?>
<?php if ($meldung): ?><p class="notice" role="alert"><?= (new \Theater\Http\ViewHelpers())->h($meldung) ?></p><?php endif; ?>
<?php if ($warn): ?>
<section><h2>Pausenhinweise</h2><ul><?php foreach ($warn as $hinweis): ?><li><?= (new \Theater\Http\ViewHelpers())->h($hinweis) ?></li><?php endforeach; ?></ul></section>
<?php endif; ?>
<section>
<h2>Proben am <?= (new \Theater\Http\ViewHelpers())->h($day) ?></h2>
<div class="scroll"><table>
<thead><tr><th>Zeit</th><th>Probe</th><th>Raum</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($rows as $list): ?>
<tr><td><?= (new \Theater\Http\ViewHelpers())->h($list['start'] . '–' . $list['end']) ?></td>
<td><a href="<?= (new \Theater\Http\ViewHelpers())->h((new \Theater\Http\ViewHelpers())->linkTo('/disposition', $day, $list['id'])) ?>#termin"><?= (new \Theater\Http\ViewHelpers())->h($list['title']) ?></a></td>
<td><?= (new \Theater\Http\ViewHelpers())->h($list['room_name']) ?></td><td><?= (new \Theater\Http\ViewHelpers())->h((new \Theater\Http\ViewHelpers())->statusText($list['status'])) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if (!$rows): ?><p>Für dieses Datum gibt es keine Proben.</p><?php endif; ?>
<?php if ($row): ?><a href="<?= (new \Theater\Http\ViewHelpers())->h((new \Theater\Http\ViewHelpers())->linkTo('/disposition', $day)) ?>#termin">Neue Probe ansetzen</a><?php endif; ?>
<?php if (!$published): ?>
<?php (new \Theater\Http\ViewHelpers())->postTo('/disposition', $day); ?><input type="hidden" name="day" value="<?= (new \Theater\Http\ViewHelpers())->h($day) ?>">
<button name="op" value="aushang">Tagesplan aushängen</button></form>
<?php else: ?><p>Der Tagesplan hängt aus. <a href="<?= (new \Theater\Http\ViewHelpers())->h((new \Theater\Http\ViewHelpers())->linkTo('/brett', $day)) ?>">Aushang ansehen</a></p><?php endif; ?>
</section>
