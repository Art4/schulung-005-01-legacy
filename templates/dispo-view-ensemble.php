<section>
<h2>Ensemble</h2>
<?php (new \Theater\Http\ViewHelpers())->postTo('/disposition', $day); ?>
<input type="hidden" name="day" value="<?= (new \Theater\Http\ViewHelpers())->h($day) ?>">
<label>Person <select name="person" required><?php (new \Theater\Http\ViewHelpers())->options($people, 0, 'Auswählen'); ?></select></label>
<button name="op" value="mitglied">Ins Ensemble aufnehmen</button></form>
<p><?= (new \Theater\Http\ViewHelpers())->h(implode(', ', $ensemble)) ?></p>
</section>
