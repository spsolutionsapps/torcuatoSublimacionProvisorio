<?php

declare(strict_types=1);

session_start();

$GLOBALS['TORCUATO_CONFIG'] = require __DIR__ . '/../php/config.php';
require_once __DIR__ . '/../php/inc/db.php';

function admin_cfg(): array
{
    /** @var array<string, mixed> */
    return $GLOBALS['TORCUATO_CONFIG'];
}

function admin_logged_in(): bool
{
    return !empty($_SESSION['admin_ok']);
}

function admin_require_login(): void
{
    if (!admin_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function admin_csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

function admin_csrf_validate(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}
