<section id="termin">
<h2><?= $row ? (new \Theater\Http\ViewHelpers())->h($row['title']) : 'Neue Probe' ?></h2>
<?php (new \Theater\Http\ViewHelpers())->postTo('/disposition', $day, $row['id'] ?? 0); ?>
<div class="grid">
<label>Titel <input name="title" value="<?= (new \Theater\Http\ViewHelpers())->h($row['title'] ?? '') ?>" required maxlength="160"></label>
<label>Produktion
<select name="production" <?= $row ? 'disabled' : '' ?>><?php (new \Theater\Http\ViewHelpers())->options($prod, $row['production'] ?? 0); ?></select></label>
<label>Datum <input type="date" name="day" required value="<?= (new \Theater\Http\ViewHelpers())->h($row['day'] ?? $day) ?>"></label>
<label>Beginn <input type="time" name="start" required value="<?= (new \Theater\Http\ViewHelpers())->h($row['start'] ?? '') ?>"></label>
<label>Ende <input type="time" name="end" required value="<?= (new \Theater\Http\ViewHelpers())->h($row['end'] ?? '') ?>"></label>
<label>Raum <select name="room"><?php (new \Theater\Http\ViewHelpers())->options($rooms, $row['room'] ?? 0); ?></select></label>
<label>Probenart <select name="kind"><?php (new \Theater\Http\ViewHelpers())->options([
    ['id' => 'L', 'name' => 'Leseprobe'], ['id' => 'R', 'name' => 'Szenische Probe'],
    ['id' => 'T', 'name' => 'Bühnenprobe mit Aufbau'], ['id' => 'F', 'name' => 'Fototermin'],
], $row['kind'] ?? 'L'); ?></select></label>
<label>Bühnenaufbau <input name="setup" value="<?= (new \Theater\Http\ViewHelpers())->h($row['setup'] ?? '') ?>"></label>
<label>Sprache <select name="language"><?php (new \Theater\Http\ViewHelpers())->options([['id' => 'de', 'name' => 'Deutsch'], ['id' => 'en', 'name' => 'Englisch']], $row['language'] ?? '', 'Wie Produktion'); ?></select></label>
<label>Inspizienz <select name="insp"><?php (new \Theater\Http\ViewHelpers())->options($people, $row['insp'] ?? null, 'Offen'); ?></select></label>
<label>Stuntkoordination <select name="stunt_coord"><?php (new \Theater\Http\ViewHelpers())->options($people, $row['stunt_coord'] ?? null, 'Offen'); ?></select></label>
<label>Originalrequisite <select name="photo_original"><?php (new \Theater\Http\ViewHelpers())->options($props, $row['photo_original'] ?? null, 'Keine'); ?></select></label>
<?php foreach (['order_fixed' => 'Reihenfolge der Durchläufe fest', 'fog' => 'Nebel', 'cues' => 'Technische Zeichen',
    'barefoot' => 'Barfußszene', 'stunt' => 'Stuntszene', 'full_run' => 'Vollständiger Durchlauf', 'approved' => 'Dispositionsfreigabe'] as $key => $label): ?>
<label class="check"><input type="checkbox" name="<?= (new \Theater\Http\ViewHelpers())->h($key) ?>" <?= ($row[$key] ?? ($key == 'order_fixed')) ? 'checked' : '' ?>> <?= (new \Theater\Http\ViewHelpers())->h($label) ?></label>
<?php endforeach; ?>
<label class="check"><input type="checkbox" name="override"> Kollidierende Raumvormerkungen freigeben</label>
</div>
<div class="buttons">
<?php if (($row['status'] ?? '') == 'X'): ?>
<button name="op" value="wieder">Wieder ansetzen</button>
<?php else: ?>
<button name="op" value="speichern"><?= $row ? 'Änderungen speichern' : 'Vormerken' ?></button>
<?php if (($row['status'] ?? '') != 'B'): ?><button name="op" value="buchen">Bestätigen</button><?php endif; ?>
<?php if ($row): ?><button name="op" value="absagen" formnovalidate>Absagen</button><?php endif; ?>
<?php endif; ?>
</div>
</form>
</section>
