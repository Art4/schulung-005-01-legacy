<section>
<h2>Zusatzbestellung</h2>
<?php (new \Theater\Http\ViewHelpers())->postTo('/disposition', $day); ?>
<input type="hidden" name="day" value="<?= (new \Theater\Http\ViewHelpers())->h($day) ?>">
<div class="grid">
<label>Person <select name="person" required><?php (new \Theater\Http\ViewHelpers())->options($people, 0, 'Auswählen'); ?></select></label>
<label>Beginn <input type="time" name="start" required></label>
<label>Ende <input type="time" name="end" required></label>
<label>Art <select name="kind"><option>Maske</option><option>Kostümanprobe</option></select></label>
</div>
<div class="buttons"><button name="op" value="zusatz">Bestellen</button></div></form>
<ul>
<?php foreach ($auxiliaries as $x): ?>
<li><?= (new \Theater\Http\ViewHelpers())->h($x['start'] . '–' . $x['end'] . ' · ' . $x['name'] . ' · ' . $x['kind']) ?></li>
<?php endforeach; ?>
</ul>
</section>
