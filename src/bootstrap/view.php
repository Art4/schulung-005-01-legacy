<?php

function val($data, $k, $default = '')
{
    return isset($data[$k]) && is_string($data[$k]) ? $data[$k] : $default;
}

/**
 * @param mixed $value
 *
 * @return string
 */
function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function linkTo($path, $day, $id = 0)
{
    $q = ['day' => $day];
    if ($id) {
        $q['id'] = $id;
    }
    return $path . '?' . http_build_query($q);
}

function postTo($url, $day, $id = 0)
{
    echo '<form method="post" action="' . h($url) . '"><input type="hidden" name="token" value="' . h($_SESSION['token']) . '">'
        . '<input type="hidden" name="return_day" value="' . h($day) . '">';
    if ($id) {
        echo '<input type="hidden" name="id" value="' . h($id) . '">';
    }
}

function options($xs, $selected, $empty = null)
{
    if ($empty !== null) {
        echo '<option value="">' . h($empty) . '</option>';
    }
    foreach ($xs as $x) {
        echo '<option value="' . h($x['id']) . '"' . ((string) $x['id'] === (string) $selected ? ' selected' : '') . '>' . h($x['name']) . '</option>';
    }
}

function statusText($status)
{
    return ['V' => 'Vormerkung', 'B' => 'Bestätigt', 'X' => 'Abgesagt'][$status] ?? '';
}

function dayPicker($path, $day)
{
    echo '<form class="inline" method="get" action="' . h($path) . '"><label>Datum <input type="date" name="day" value="'
        . h($day) . '" required></label> <button>Anzeigen</button></form>';
}

/**
 * @param string $title
 * @param string $html
 * @param string $day
 *
 * @return string
 */
function seite($title, $html, $day)
{
    ob_start();
    require dirname(__DIR__, 2) . '/templates/layout.php';

    return ob_get_clean();
}
