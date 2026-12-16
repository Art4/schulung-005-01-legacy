<?php dayPicker('/disposition', $day); ?>
<?php if ($meldung): ?><p class="notice" role="alert"><?= h($meldung) ?></p><?php endif; ?>
<?php if ($warn): ?>
<section><h2>Pausenhinweise</h2><ul><?php foreach ($warn as $hinweis): ?><li><?= h($hinweis) ?></li><?php endforeach; ?></ul></section>
<?php endif; ?>
<section>
<h2>Proben am <?= h($day) ?></h2>
<div class="scroll"><table>
<thead><tr><th>Zeit</th><th>Probe</th><th>Raum</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($rows as $list): ?>
<tr><td><?= h($list['start'] . '–' . $list['end']) ?></td>
<td><a href="<?= h(linkTo('/disposition', $day, $list['id'])) ?>#termin"><?= h($list['title']) ?></a></td>
<td><?= h($list['room_name']) ?></td><td><?= h(statusText($list['status'])) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if (!$rows): ?><p>Für dieses Datum gibt es keine Proben.</p><?php endif; ?>
<?php if ($row): ?><a href="<?= h(linkTo('/disposition', $day)) ?>#termin">Neue Probe ansetzen</a><?php endif; ?>
<?php if (!$published): ?>
<?php postTo('/disposition', $day); ?><input type="hidden" name="day" value="<?= h($day) ?>">
<button name="op" value="aushang">Tagesplan aushängen</button></form>
<?php else: ?><p>Der Tagesplan hängt aus. <a href="<?= h(linkTo('/brett', $day)) ?>">Aushang ansehen</a></p><?php endif; ?>
</section>
