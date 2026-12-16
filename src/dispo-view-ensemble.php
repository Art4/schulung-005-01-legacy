<section>
<h2>Ensemble</h2>
<?php postTo('/disposition', $day); ?>
<input type="hidden" name="day" value="<?= h($day) ?>">
<label>Person <select name="person" required><?php options($people, 0, 'Auswählen'); ?></select></label>
<button name="op" value="mitglied">Ins Ensemble aufnehmen</button></form>
<p><?= h(implode(', ', $ensemble)) ?></p>
</section>
