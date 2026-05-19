<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
admin_require_login();

$filtro = $_GET['ver'] ?? 'activos';
$filtro = is_string($filtro) ? $filtro : 'activos';

$pdo = db();
$sql = 'SELECT * FROM submissions WHERE 1=1';
$params = [];

if ($filtro === 'archivados') {
    $sql .= ' AND archived = 1';
} elseif ($filtro === 'todos') {
    // sin filtro archived
} else {
    $sql .= ' AND archived = 0';
}

$sql .= ' ORDER BY datetime(created_at) DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$csrf = admin_csrf_token();

function h(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mensajes — Torcuato Admin</title>
  <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
  <header class="topbar">
    <h1>Mensajes y CV</h1>
    <nav class="tabs">
      <a href="index.php?ver=activos" class="<?= $filtro === 'activos' ? 'active' : '' ?>">Activos</a>
      <a href="index.php?ver=archivados" class="<?= $filtro === 'archivados' ? 'active' : '' ?>">Archivados</a>
      <a href="index.php?ver=todos" class="<?= $filtro === 'todos' ? 'active' : '' ?>">Todos</a>
      <a href="logout.php" class="logout">Salir</a>
    </nav>
  </header>

  <main class="container">
    <?php if ($rows === []): ?>
      <p class="muted">No hay registros en esta vista.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Tipo</th>
              <th>Nombre</th>
              <th>Email</th>
              <th>Teléfono</th>
              <th>Detalle / CV</th>
              <th class="col-actions">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr class="<?= !empty($r['archived']) ? 'archived' : '' ?>">
                <td><?= h($r['created_at'] ?? '') ?></td>
                <td><?= ($r['type'] ?? '') === 'cv' ? 'CV' : 'Consulta' ?></td>
                <td><?= h($r['nombre'] ?? '') ?></td>
                <td><a href="mailto:<?= h($r['email'] ?? '') ?>"><?= h($r['email'] ?? '') ?></a></td>
                <td><?= h($r['telefono'] ?? '') ?></td>
                <td class="cell-detail">
                  <?php if (($r['type'] ?? '') === 'cv'): ?>
                    <?php if (!empty($r['cv_stored_path'])): ?>
                      <a href="download-cv.php?id=<?= (int) ($r['id'] ?? 0) ?>">Descargar <?= h($r['cv_original_name'] ?? 'CV') ?></a>
                    <?php endif; ?>
                    <?php if (!empty($r['consulta'])): ?>
                      <div class="msg-preview"><?= nl2br(h($r['consulta'])) ?></div>
                    <?php endif; ?>
                  <?php else: ?>
                    <div class="msg-preview"><?= nl2br(h($r['consulta'] ?? '')) ?></div>
                  <?php endif; ?>
                </td>
                <td class="col-actions">
                  <div class="action-forms">
                    <?php if (empty($r['archived'])): ?>
                      <form method="post" action="action.php" onsubmit="return confirm('¿Archivar este mensaje?');">
                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                        <input type="hidden" name="do" value="archive">
                        <input type="hidden" name="id" value="<?= (int) ($r['id'] ?? 0) ?>">
                        <button type="submit" class="btn-small">Archivar</button>
                      </form>
                    <?php else: ?>
                      <form method="post" action="action.php">
                        <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                        <input type="hidden" name="do" value="unarchive">
                        <input type="hidden" name="id" value="<?= (int) ($r['id'] ?? 0) ?>">
                        <button type="submit" class="btn-small">Desarchivar</button>
                      </form>
                    <?php endif; ?>
                    <form method="post" action="action.php" onsubmit="return confirm('¿Eliminar definitivamente? Esta acción no se puede deshacer.');">
                      <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                      <input type="hidden" name="do" value="delete">
                      <input type="hidden" name="id" value="<?= (int) ($r['id'] ?? 0) ?>">
                      <button type="submit" class="btn-small btn-danger">Eliminar</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </main>
</body>
</html>
