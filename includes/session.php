<?php
/**
 * Safe session bootstrapper using a local project session directory.
 */
declare(strict_types=1);

function start_clinic_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $localSessionDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'sessions';
    if (!is_dir($localSessionDir)) {
        @mkdir($localSessionDir, 0775, true);
    }
    if (is_dir($localSessionDir)) {
        session_save_path($localSessionDir);
    }

    session_start();
}
