<section id="termin">
<h2><?= $row ? h($row['title']) : 'Neue Probe' ?></h2>
<?php postTo('/disposition', $day, $row['id'] ?? 0); ?>
<div class="grid">
<label>Titel <input name="title" value="<?= h($row['title'] ?? '') ?>" required maxlength="160"></label>
<label>Produktion
<select name="production" <?= $row ? 'disabled' : '' ?>><?php options($prod, $row['production'] ?? 0); ?></select></label>
<label>Datum <input type="date" name="day" required value="<?= h($row['day'] ?? $day) ?>"></label>
<label>Beginn <input type="time" name="start" required value="<?= h($row['start'] ?? '') ?>"></label>
<label>Ende <input type="time" name="end" required value="<?= h($row['end'] ?? '') ?>"></label>
<label>Raum <select name="room"><?php options($rooms, $row['room'] ?? 0); ?></select></label>
<label>Probenart <select name="kind"><?php options([
    ['id' => 'L', 'name' => 'Leseprobe'], ['id' => 'R', 'name' => 'Szenische Probe'],
    ['id' => 'T', 'name' => 'Bühnenprobe mit Aufbau'], ['id' => 'F', 'name' => 'Fototermin'],
], $row['kind'] ?? 'L'); ?></select></label>
<label>Bühnenaufbau <input name="setup" value="<?= h($row['setup'] ?? '') ?>"></label>
<label>Sprache <select name="language"><?php options([['id' => 'de', 'name' => 'Deutsch'], ['id' => 'en', 'name' => 'Englisch']], $row['language'] ?? '', 'Wie Produktion'); ?></select></label>
<label>Inspizienz <select name="insp"><?php options($people, $row['insp'] ?? null, 'Offen'); ?></select></label>
<label>Stuntkoordination <select name="stunt_coord"><?php options($people, $row['stunt_coord'] ?? null, 'Offen'); ?></select></label>
<label>Originalrequisite <select name="photo_original"><?php options($props, $row['photo_original'] ?? null, 'Keine'); ?></select></label>
<?php foreach (['order_fixed' => 'Reihenfolge der Durchläufe fest', 'fog' => 'Nebel', 'cues' => 'Technische Zeichen',
    'barefoot' => 'Barfußszene', 'stunt' => 'Stuntszene', 'full_run' => 'Vollständiger Durchlauf', 'approved' => 'Dispositionsfreigabe'] as $key => $label): ?>
<label class="check"><input type="checkbox" name="<?= h($key) ?>" <?= ($row[$key] ?? ($key == 'order_fixed')) ? 'checked' : '' ?>> <?= h($label) ?></label>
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
