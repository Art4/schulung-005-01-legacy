<?php
if ($row): ?>
<section>
<h2>Bestellungen</h2>
<p><a href="<?= (new \Theater\Http\ViewHelpers())->h((new \Theater\Http\ViewHelpers())->linkTo('/besetzung', $day, $row['id'])) ?>">Besetzung dieser Probe bearbeiten</a></p>
<div class="scroll"><table>
<thead><tr><th>Bestellung</th><th>Durchlauf</th><th>Minuten ab Probenbeginn</th><th>Wiedergabe</th></tr></thead>
<tbody>
<?php foreach ($slots as $s): ?>
<tr>
<td><?= (new \Theater\Http\ViewHelpers())->h($s['label']) ?>
<?php if ($s['troupe']): ?>
<br><small><?= (new \Theater\Http\ViewHelpers())->h(implode(', ', $s['member_names'])) ?></small>
<?php endif; ?>
</td>
<td><?= (new \Theater\Http\ViewHelpers())->h($s['scene']) ?></td>
<td><?= $s['a'] === null ? 'Gesamte Probe' : (new \Theater\Http\ViewHelpers())->h($s['a'] . '–' . $s['b']) ?></td>
<td><?= $s['recorded'] ? 'Aufnahme' : 'Live' ?>
<?php if ($row['status'] != 'X'): ?>
<?php (new \Theater\Http\ViewHelpers())->postTo('/disposition', $day, $row['id']); ?>
<input type="hidden" name="slot" value="<?= (new \Theater\Http\ViewHelpers())->h($s['id']) ?>">
<?php if ($s['troupe']): ?>
<label>Person <select name="person"><?php (new \Theater\Http\ViewHelpers())->options($people, 0, 'Auswählen'); ?></select></label>
<button name="op" value="nachbestellen">Bestellen</button>
<button name="op" value="gruppen_ausnahme">Ausnehmen</button>
<?php else: ?>
<button name="op" value="aufnahme"><?= $s['recorded'] ? 'Live sprechen' : 'Aufnahme verwenden' ?></button>
<?php endif; ?>
</form>
<?php endif; ?>
</td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if ($row['status'] != 'X'): ?>
<h3>Bestellung hinzufügen</h3>
<?php (new \Theater\Http\ViewHelpers())->postTo('/disposition', $day, $row['id']); ?>
<div class="grid">
<label>Rolle <select name="role"><?php (new \Theater\Http\ViewHelpers())->options($roles, 0, '–'); ?></select></label>
<label>Person <select name="person"><?php (new \Theater\Http\ViewHelpers())->options($people, 0, '–'); ?></select></label>
<label>Ensemble <select name="troupe"><option value="">–</option><option value="1">Ensemble 1</option></select></label>
<label>Durchlauf <input name="scene"></label>
<label>Ab Minute <input name="a" type="number" min="0" max="1439"></label>
<label>Bis Minute <input name="b" type="number" min="1" max="1439"></label>
<label class="check"><input name="costume" type="checkbox"> Kostümwechsel</label>
<label class="check"><input name="recorded" type="checkbox"> Aufnahme</label>
</div><div class="buttons"><button name="op" value="einsatz">Hinzufügen</button></div></form>
<?php endif; ?>
</section>
<?php endif; ?>
