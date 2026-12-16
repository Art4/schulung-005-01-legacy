<?php

declare(strict_types=1);

namespace Theater\Http;

use RuntimeException;
use Theater\Persistence\Db;

/**
 * Session save-path and CSRF token bootstrap formerly private on {@see AppFront}.
 *
 * @SuppressWarnings("PHPMD.ErrorControlOperator")
 * @SuppressWarnings("PHPMD.Superglobals")
 */
final class SessionBootstrap
{
    public function ensure(): void
    {
        $sessions = (new Db())->theaterFile() . '.sessions';
        if (!is_dir($sessions) && !@mkdir($sessions, 0700, true) && !is_dir($sessions)) {
            throw new RuntimeException('Sitzungsverzeichnis konnte nicht angelegt werden.');
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_save_path($sessions);
            session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'cookie_httponly' => 1, 'cookie_samesite' => 'Strict']);
        }
        if (!isset($_SESSION['token'])) {
            $_SESSION['token'] = bin2hex(random_bytes(24));
        }
    }
}
