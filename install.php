<?php

declare(strict_types=1);

/**
 * Instalador único: crea config.local.php, carpetas, base SQLite y bloquea al terminar.
 *
 * Después de usarlo en producción, borrá este archivo por FTP/SSH (recomendado).
 */

$lockFile = __DIR__ . '/php/install.lock';

if (isset($_GET['ok']) && $_GET['ok'] === '1') {
    showSuccessPage();
    exit;
}

if (is_file($lockFile)) {
    showBlockedPage($lockFile);
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mail = trim((string) ($_POST['mail_to'] ?? ''));
    $user = trim((string) ($_POST['admin_user'] ?? ''));
    $pass = (string) ($_POST['admin_pass'] ?? '');
    $pass2 = (string) ($_POST['admin_pass_confirm'] ?? '');

    if ($mail === '' || !filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Ingresá un email válido donde recibir las notificaciones.';
    }

    if ($user === '' || strlen($user) > 120) {
        $errors[] = 'Usuario admin: entre 1 y 120 caracteres.';
    }

    if (strlen($pass) < 8) {
        $errors[] = 'La clave debe tener al menos 8 caracteres.';
    }

    if ($pass !== $pass2) {
        $errors[] = 'Las claves no coinciden.';
    }

    if ($errors === []) {
        if (!extension_loaded('pdo_sqlite')) {
            $errors[] = 'PHP necesita la extensión pdo_sqlite activada en el servidor.';
        }
    }

    if ($errors === []) {
        $dirs = [
            __DIR__ . '/php/data',
            __DIR__ . '/uploads/cvs',
        ];

        foreach ($dirs as $dir) {
            if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
                $errors[] = 'No se pudo crear la carpeta: ' . htmlspecialchars($dir, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                break;
            }
        }
    }

    if ($errors === []) {
        $htaccess = __DIR__ . '/uploads/cvs/.htaccess';
        if (!is_file($htaccess)) {
            $htBody = <<<'HTA'
# Bloquear ejecución de PHP en uploads (Apache)
<FilesMatch "\.(php|phtml|php5)$">
  Require all denied
</FilesMatch>

HTA;
            @file_put_contents($htaccess, $htBody);
        }

        $hash = password_hash($pass, PASSWORD_DEFAULT);
        if ($hash === false) {
            $errors[] = 'No se pudo generar el hash de la contraseña.';
        } else {
            $localPath = __DIR__ . '/php/config.local.php';
            $export = var_export(
                [
                    'mail_to' => $mail,
                    'admin_user' => $user,
                    'admin_pass_hash' => $hash,
                ],
                true
            );

            $phpFile = "<?php\n\ndeclare(strict_types=1);\n\n/** Generado por install.php — no editar a mano salvo que sepas lo que hacés */\nreturn {$export};\n";

            if (@file_put_contents($localPath, $phpFile) === false) {
                $errors[] = 'No se pudo escribir php/config.local.php (¿permisos de escritura?).';
            }
        }
    }

    if ($errors === []) {
        try {
            require_once __DIR__ . '/php/inc/db.php';
            db();
        } catch (Throwable $e) {
            $errors[] = 'La base de datos no se pudo inicializar: revisá permisos en php/data/';
        }
    }

    if ($errors === []) {
        $lockBody = 'Instalación completada: ' . gmdate('c') . " UTC\nEliminá install.php del servidor cuando puedas.\n";
        if (@file_put_contents($lockFile, $lockBody) === false) {
            $errors[] = 'No se pudo crear php/install.lock. Borrá install.php manualmente y creá config solo con config.example.php.';
        }
    }

    if ($errors === []) {
        header('Location: install.php?ok=1', true, 302);
        exit;
    }
}

showFormPage($errors);
exit;

/** @param list<string> $errors */
function showFormPage(array $errors): void
{
    $mail = htmlspecialchars((string) ($_POST['mail_to'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $user = htmlspecialchars((string) ($_POST['admin_user'] ?? 'admintorcuato.com'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Instalación — Torcuato</title>
  <style>
    :root { color-scheme: dark; }
    body { font-family: system-ui, sans-serif; background: #0a0a0c; color: #eee; margin: 0; padding: 2rem; line-height: 1.5; }
    .wrap { max-width: 440px; margin: 0 auto; }
    h1 { font-size: 1.35rem; margin: 0 0 0.5rem; }
    p.lead { color: #9ca3af; font-size: 0.9rem; margin: 0 0 1.5rem; }
    .err { background: rgba(239,68,68,.12); border: 1px solid rgba(239,68,68,.35); color: #fecaca; padding: 0.75rem 1rem; border-radius: 10px; margin-bottom: 1rem; font-size: 0.9rem; }
    .err ul { margin: 0.35rem 0 0 1rem; padding: 0; }
    label { display: block; font-size: 0.8rem; color: #9ca3af; margin-bottom: 0.35rem; }
    input { width: 100%; box-sizing: border-box; padding: 0.65rem 0.75rem; border-radius: 10px; border: 1px solid rgba(255,255,255,.12); background: #121216; color: #fff; margin-bottom: 1rem; }
    button { width: 100%; padding: 0.85rem; border: none; border-radius: 12px; font-weight: 800; cursor: pointer;
      background: linear-gradient(90deg, #22d3ee, #ec4899); color: #050505; margin-top: 0.5rem; }
    .hint { font-size: 0.75rem; color: #6b7280; margin-top: 1.25rem; }
    .warn { background: rgba(234,179,8,.12); border: 1px solid rgba(234,179,8,.35); color: #fef08a; padding: 0.75rem 1rem; border-radius: 10px; margin-bottom: 1rem; font-size: 0.85rem; }
  </style>
</head>
<body>
  <div class="wrap">
    <h1>Instalar Torcuato Web</h1>
    <p class="lead">Una sola vez: configurá mail, usuario del panel admin y clave. Se crearán carpetas y la base de datos.</p>

    <?php if (is_file(__DIR__ . '/php/config.local.php')): ?>
      <div class="warn">
        Ya existe <code>php/config.local.php</code>. Si instalás de nuevo, <strong>se sobrescribe</strong> con estos datos (salvo que hagas backup antes).
      </div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
      <div class="err">
        <strong>Revisá lo siguiente:</strong>
        <ul>
          <?php foreach ($errors as $e): ?>
            <li><?= htmlspecialchars($e, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
      <label for="mail_to">Email para recibir consultas y avisos de CV</label>
      <input type="email" id="mail_to" name="mail_to" required value="<?= $mail ?>" placeholder="vos@ejemplo.com">

      <label for="admin_user">Usuario del admin (/admin/)</label>
      <input type="text" id="admin_user" name="admin_user" required value="<?= $user ?>" maxlength="120" autocomplete="username">

      <label for="admin_pass">Clave del admin</label>
      <input type="password" id="admin_pass" name="admin_pass" required minlength="8" autocomplete="new-password">

      <label for="admin_pass_confirm">Repetí la clave</label>
      <input type="password" id="admin_pass_confirm" name="admin_pass_confirm" required minlength="8" autocomplete="new-password">

      <button type="submit">Instalar</button>
    </form>

    <p class="hint">Subí todo el proyecto al hosting con PHP 8+ y extensiones <code>pdo_sqlite</code> y <code>fileinfo</code>. Esta URL debe ser la raíz del sitio (donde está index.html).</p>
  </div>
</body>
</html>
    <?php
}

function showSuccessPage(): void
{
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Listo — Torcuato</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #0a0a0c; color: #eee; margin: 0; padding: 2rem; line-height: 1.6; }
    .wrap { max-width: 480px; margin: 0 auto; }
    .ok { background: rgba(34,197,94,.12); border: 1px solid rgba(34,197,94,.35); color: #bbf7d0; padding: 1rem 1.25rem; border-radius: 12px; margin-bottom: 1.25rem; }
    a { color: #7dd3fc; }
    ul { padding-left: 1.1rem; }
    code { background: rgba(255,255,255,.06); padding: 0.15rem 0.35rem; border-radius: 6px; }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="ok">
      <strong>Instalación completada.</strong> Ya podés usar el sitio y el panel.
    </div>
    <p>Enlaces útiles:</p>
    <ul>
      <li><a href="index.html">Inicio del sitio</a></li>
      <li><a href="admin/login.php">Panel admin</a></li>
    </ul>
    <p><strong>Importante:</strong> borrá el archivo <code>install.php</code> del servidor cuando termines (así nadie puede intentar reinstalar si borra el lock). Si necesitás reinstalar, borrá manualmente <code>php/install.lock</code> y <code>php/config.local.php</code> y volvé a subir <code>install.php</code>.</p>
  </div>
</body>
</html>
    <?php
}

function showBlockedPage(string $lockFile): void
{
    $exists = is_readable($lockFile) ? (string) file_get_contents($lockFile) : '';
    ?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ya instalado — Torcuato</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #0a0a0c; color: #eee; margin: 0; padding: 2rem; line-height: 1.6; }
    .wrap { max-width: 520px; margin: 0 auto; }
    code { background: rgba(255,255,255,.06); padding: 0.15rem 0.4rem; border-radius: 6px; }
    pre { background: #121216; padding: 1rem; border-radius: 10px; overflow: auto; font-size: 0.8rem; color: #9ca3af; }
    a { color: #7dd3fc; }
  </style>
</head>
<body>
  <div class="wrap">
    <h1>Ya está instalado</h1>
    <p>El archivo <code>php/install.lock</code> existe; el instalador no vuelve a ejecutarse por seguridad.</p>
    <?php if ($exists !== ''): ?>
      <pre><?= htmlspecialchars($exists, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre>
    <?php endif; ?>
    <p>Para <strong>reinstalar</strong> (solo vos): borrá por FTP/SSH <code>php/install.lock</code> y <code>php/config.local.php</code>, subí de nuevo <code>install.php</code> si lo habías borrado, y abrí esta URL.</p>
    <p><a href="index.html">Ir al sitio</a> · <a href="admin/login.php">Ir al admin</a></p>
  </div>
</body>
</html>
    <?php
}
