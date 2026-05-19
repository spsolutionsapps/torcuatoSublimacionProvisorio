<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

if (admin_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf'] ?? '';
    if (!admin_csrf_validate(is_string($token) ? $token : null)) {
        $error = 'Sesión expirada. Recargá la página.';
    } else {
        $user = trim((string) ($_POST['user'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        $cfg = admin_cfg();
        $expectedUser = (string) ($cfg['admin_user'] ?? '');
        $hash = (string) ($cfg['admin_pass_hash'] ?? '');

        if ($expectedUser === '' || $hash === '') {
            $error = 'Falta configurar admin en php/config.local.php.';
        } elseif (!hash_equals($expectedUser, $user)) {
            $error = 'Usuario o clave incorrectos.';
        } elseif (!password_verify($pass, $hash)) {
            $error = 'Usuario o clave incorrectos.';
        } else {
            $_SESSION['admin_ok'] = true;
            header('Location: index.php');
            exit;
        }
    }
}

$csrf = admin_csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin — Torcuato</title>
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="login-page">
  <div class="login-card">
    <h1>Torcuato · Admin</h1>
    <?php if ($error !== ''): ?>
      <p class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post" class="stack">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
      <label>
        Usuario
        <input name="user" type="text" autocomplete="username" required>
      </label>
      <label>
        Clave
        <input name="password" type="password" autocomplete="current-password" required>
      </label>
      <button type="submit" class="btn-primary">Entrar</button>
    </form>
  </div>
</body>
</html>
