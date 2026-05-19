<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
admin_require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed');
}

$token = $_POST['csrf'] ?? '';
if (!admin_csrf_validate(is_string($token) ? $token : null)) {
    http_response_code(403);
    exit('CSRF');
}

$do = (string) ($_POST['do'] ?? '');
$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    header('Location: index.php');
    exit;
}

$pdo = db();

if ($do === 'archive') {
    $stmt = $pdo->prepare('UPDATE submissions SET archived = 1 WHERE id = ?');
    $stmt->execute([$id]);
} elseif ($do === 'unarchive') {
    $stmt = $pdo->prepare('UPDATE submissions SET archived = 0 WHERE id = ?');
    $stmt->execute([$id]);
} elseif ($do === 'delete') {
    $stmt = $pdo->prepare('SELECT type, cv_stored_path FROM submissions WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && ($row['type'] ?? '') === 'cv' && !empty($row['cv_stored_path'])) {
        $root = realpath(__DIR__ . '/..');
        $rel = (string) $row['cv_stored_path'];
        $full = $root ? realpath($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel)) : false;
        $base = $root ? realpath($root . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'cvs') : false;
        if ($full && $base && str_starts_with($full, $base) && is_file($full)) {
            @unlink($full);
        }
    }
    $del = $pdo->prepare('DELETE FROM submissions WHERE id = ?');
    $del->execute([$id]);
} else {
    http_response_code(400);
    exit('Bad request');
}

header('Location: index.php');
exit;
