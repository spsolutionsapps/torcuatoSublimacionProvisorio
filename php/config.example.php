<?php

declare(strict_types=1);

/**
 * Opción rápida en producción: subí el proyecto y abrí /install.php una vez.
 *
 * Manual: copiá este archivo a config.local.php y completá los valores.
 * Nunca subas config.local.php al repositorio (contiene secretos).
 */
return [
    'mail_to' => 'tu@email.com',
    /** Usuario para entrar a /admin/ */
    'admin_user' => 'admintorcuato.com',
    /**
     * Generá el hash con:
     * php -r "echo password_hash('tu_clave_segura', PASSWORD_DEFAULT);"
     */
    'admin_pass_hash' => '',
];
