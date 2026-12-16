<?php

declare(strict_types=1);

namespace Theater\Http;

/**
 * HTML / page helpers formerly procedural in src/bootstrap/view.php.
 *
 * @SuppressWarnings("PHPMD.ShortMethodName")
 * @SuppressWarnings("PHPMD.ShortVariable")
 * @SuppressWarnings("PHPMD.Superglobals")
 * @SuppressWarnings("PHPMD.UnusedFormalParameter")
 */
final class ViewHelpers
{
    /**
     * @param array<array-key, mixed> $data
     * @param array-key               $k
     * @param mixed                   $default
     *
     * @return mixed
     */
    public function val(array $data, $k, $default = '')
    {
        return isset($data[$k]) && is_string($data[$k]) ? $data[$k] : $default;
    }

    /**
     * @param mixed $value
     */
    public function h($value): string
    {
        // Same coercion as the former global h(); annotate rather than narrow the parameter.
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); // @phpstan-ignore cast.string
    }

    /**
     * @param mixed $path
     * @param mixed $day
     * @param mixed $id
     */
    public function linkTo($path, $day, $id = 0): string
    {
        $q = ['day' => $day];
        if ($id) {
            $q['id'] = $id;
        }

        /** @var string $path */
        return $path . '?' . http_build_query($q);
    }

    /**
     * @param mixed $url
     * @param mixed $day
     * @param mixed $id
     */
    public function postTo($url, $day, $id = 0): void
    {
        echo '<form method="post" action="' . $this->h($url) . '"><input type="hidden" name="token" value="' . $this->h($_SESSION['token']) . '">'
            . '<input type="hidden" name="return_day" value="' . $this->h($day) . '">';
        if ($id) {
            echo '<input type="hidden" name="id" value="' . $this->h($id) . '">';
        }
    }

    /**
     * @param iterable<int, array{id: mixed, name: mixed}> $xs
     * @param mixed                                        $selected
     * @param mixed                                        $empty
     */
    public function options($xs, $selected, $empty = null): void
    {
        if ($empty !== null) {
            echo '<option value="">' . $this->h($empty) . '</option>';
        }
        foreach ($xs as $x) {
            // Preserve former loose id/name stringification.
            echo '<option value="' . $this->h($x['id']) . '"' . ((string) $x['id'] === (string) $selected ? ' selected' : '') . '>' . $this->h($x['name']) . '</option>'; // @phpstan-ignore cast.string, cast.string
        }
    }

    /**
     * @param mixed $status
     *
     * @return string
     */
    public function statusText($status)
    {
        /**
         * @var array<string, string> $map
         * @phpstan-var array<mixed, string> $map
         */
        $map = ['V' => 'Vormerkung', 'B' => 'Bestätigt', 'X' => 'Abgesagt'];

        return $map[$status] ?? ''; // @phpstan-ignore offsetAccess.invalidOffset (same loose key as former global)
    }

    /**
     * @param mixed $path
     * @param mixed $day
     */
    public function dayPicker($path, $day): void
    {
        echo '<form class="inline" method="get" action="' . $this->h($path) . '"><label>Datum <input type="date" name="day" value="'
            . $this->h($day) . '" required></label> <button>Anzeigen</button></form>';
    }

    /**
     * @param string $title
     * @param string $html
     * @param string $day
     */
    public function seite($title, $html, $day): string
    {
        ob_start();
        require dirname(__DIR__, 3) . '/templates/layout.php';
        $out = ob_get_clean();

        return $out === false ? '' : $out;
    }

    /**
     * Render a PHP template with an explicit variable map (replaces inline extract in controllers).
     *
     * @param array<string, mixed> $vars
     */
    public function renderTemplate(string $absolutePath, array $vars): string
    {
        ob_start();
        (static function (string $path, array $scope): void {
            extract($scope, EXTR_SKIP);
            require $path;
        })($absolutePath, $vars);
        $out = ob_get_clean();

        return $out === false ? '' : $out;
    }
}
