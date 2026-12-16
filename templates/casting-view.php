<?php
(new \Theater\Http\ViewHelpers())->dayPicker('/besetzung', $day); ?>
<?php if ($meldung): ?><p class="notice" role="alert"><?= (new \Theater\Http\ViewHelpers())->h($meldung) ?></p><?php endif; ?>
<?php if ($probe): ?>
<section>
<h2><?= (new \Theater\Http\ViewHelpers())->h($probe['title']) ?></h2>
<p><?= (new \Theater\Http\ViewHelpers())->h($probe['day'] . ' · ' . $probe['start'] . ' · ' . $probeLanguage) ?></p>
<?php foreach ($abdeckungen as $x): ?>
<?php (new \Theater\Http\ViewHelpers())->postTo('/besetzung', $day, $probe['id']); ?>
<input type="hidden" name="role" value="<?= (new \Theater\Http\ViewHelpers())->h($x['id']) ?>">
<label><?= (new \Theater\Http\ViewHelpers())->h($x['name']) ?> <select name="person"><?php (new \Theater\Http\ViewHelpers())->options($x['candidates'], $x['cover'], 'Keine Einzelabdeckung'); ?></select></label>
<button name="op" value="abdeckung">Einzelabdeckung speichern</button></form>
<?php endforeach; ?>
<a href="<?= (new \Theater\Http\ViewHelpers())->h((new \Theater\Http\ViewHelpers())->linkTo('/disposition', $probe['day'], $probe['id'])) ?>#termin">Zur Probe</a>
</section>
<?php endif; ?>
<section>
<h2>Stammbesetzung</h2>
<p>Eine Übernahme gilt für betroffene Proben ab <?= (new \Theater\Http\ViewHelpers())->h($day) ?>.</p>
<div class="scroll"><table>
<thead><tr><th>Produktion</th><th>Rolle</th><th>Aktiv</th><th>Zweitbesetzung</th><th></th></tr></thead>
<tbody><?php foreach ($roles as $r): ?>
<tr><td><?= (new \Theater\Http\ViewHelpers())->h($r['prod']) ?></td><td><?= (new \Theater\Http\ViewHelpers())->h($r['name']) ?></td><td><?= (new \Theater\Http\ViewHelpers())->h($r['erst'] ?? 'Offen') ?></td><td><?= (new \Theater\Http\ViewHelpers())->h($r['zweit'] ?? '–') ?></td>
<td>
<?php (new \Theater\Http\ViewHelpers())->postTo('/besetzung', $day); ?><input type="hidden" name="day" value="<?= (new \Theater\Http\ViewHelpers())->h($day) ?>"><input type="hidden" name="role" value="<?= (new \Theater\Http\ViewHelpers())->h($r['id']) ?>">
<?php if ($r['alternate']): ?><button name="op" value="uebernehmen">Zweitbesetzung übernehmen</button><?php endif; ?>
<?php if ($r['active']): ?><button name="op" value="aufheben">Aktive Besetzung aufheben</button><?php endif; ?>
</form>
</td></tr>
<?php endforeach; ?></tbody>
</table></div>
</section>
<section>
<h2>Proben mit Rollenbestellung am <?= (new \Theater\Http\ViewHelpers())->h($day) ?></h2>
<ul>
<?php foreach ($dayProbes as $p): ?>
<li><?= (new \Theater\Http\ViewHelpers())->h($p['start']) ?> <a href="<?= (new \Theater\Http\ViewHelpers())->h((new \Theater\Http\ViewHelpers())->linkTo('/besetzung', $day, $p['id'])) ?>"><?= (new \Theater\Http\ViewHelpers())->h($p['title']) ?></a></li>
<?php endforeach; ?>
</ul>
</section>
