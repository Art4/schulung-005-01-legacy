<?php

declare(strict_types=1);

namespace Theater\Http;

/**
 * HTML / page helpers formerly procedural in src/bootstrap/view.php.
 *
 * @SuppressWarnings("PHPMD.ShortMethodName")
 * @SuppressWarnings("PHPMD.Superglobals")
 */
final class ViewHelpers
{
    public static function val($data, $k, $default = '')
    {
        return isset($data[$k]) && is_string($data[$k]) ? $data[$k] : $default;
    }

    /**
     * @param mixed $value
     *
     * @return string
     */
    public static function h($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function linkTo($path, $day, $id = 0)
    {
        $q = ['day' => $day];
        if ($id) {
            $q['id'] = $id;
        }

        return $path . '?' . http_build_query($q);
    }

    public static function postTo($url, $day, $id = 0)
    {
        echo '<form method="post" action="' . self::h($url) . '"><input type="hidden" name="token" value="' . self::h($_SESSION['token']) . '">'
            . '<input type="hidden" name="return_day" value="' . self::h($day) . '">';
        if ($id) {
            echo '<input type="hidden" name="id" value="' . self::h($id) . '">';
        }
    }

    public static function options($xs, $selected, $empty = null)
    {
        if ($empty !== null) {
            echo '<option value="">' . self::h($empty) . '</option>';
        }
        foreach ($xs as $x) {
            echo '<option value="' . self::h($x['id']) . '"' . ((string) $x['id'] === (string) $selected ? ' selected' : '') . '>' . self::h($x['name']) . '</option>';
        }
    }

    public static function statusText($status)
    {
        return ['V' => 'Vormerkung', 'B' => 'Bestätigt', 'X' => 'Abgesagt'][$status] ?? '';
    }

    public static function dayPicker($path, $day)
    {
        echo '<form class="inline" method="get" action="' . self::h($path) . '"><label>Datum <input type="date" name="day" value="'
            . self::h($day) . '" required></label> <button>Anzeigen</button></form>';
    }

    /**
     * @param string $title
     * @param string $html
     * @param string $day
     *
     * @return string
     */
    public static function seite($title, $html, $day)
    {
        ob_start();
        require dirname(__DIR__, 3) . '/templates/layout.php';

        return ob_get_clean();
    }
}
