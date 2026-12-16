<?php if ($holds): ?><section><h2>Offene Gastabsagen</h2>
<?php foreach ($holds as $g): ?>
<?php postTo('/disposition', $day, $g['rehearsal']); ?>
<input type="hidden" name="day" value="<?= h($day) ?>"><input type="hidden" name="person" value="<?= h($g['person']) ?>">
<label><?= h($g['name'] . ' · ' . $g['title']) ?>
<select name="release"><option value="empfangen">Absage zur Kenntnis genommen</option><option value="anderweitig">Anderweitige Zusage erfasst</option></select></label>
<button name="op" value="gast">Erfassen</button></form>
<?php endforeach; ?>
</section><?php endif; ?>
