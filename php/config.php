<?php

declare(strict_types=1);

$cfg = [
    'mail_to' => 'sebaspado@gmail.com',
    'admin_user' => '',
    'admin_pass_hash' => '',
];

$localPath = __DIR__ . '/config.local.php';
if (is_readable($localPath)) {
    /** @var array<string, mixed> $local */
    $local = require $localPath;
    $cfg = array_merge($cfg, $local);
}

return $cfg;
