<?php

declare(strict_types=1);

require __DIR__ . '/bootstrap.php';
admin_require_login();

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit('Not found');
}

$pdo = db();
$stmt = $pdo->prepare('SELECT type, cv_stored_path, cv_original_name FROM submissions WHERE id = ?');
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || ($row['type'] ?? '') !== 'cv' || empty($row['cv_stored_path'])) {
    http_response_code(404);
    exit('Not found');
}

$root = realpath(__DIR__ . '/..');
if ($root === false) {
    http_response_code(500);
    exit;
}

$rel = str_replace('/', DIRECTORY_SEPARATOR, (string) $row['cv_stored_path']);
$full = realpath($root . DIRECTORY_SEPARATOR . $rel);
$base = realpath($root . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'cvs');

if ($full === false || $base === false || !str_starts_with($full, $base) || !is_readable($full)) {
    http_response_code(404);
    exit('Not found');
}

$name = (string) ($row['cv_original_name'] ?? 'curriculum');
$name = preg_replace('/[^\p{L}\p{N}\._\- ]/u', '_', $name) ?: 'curriculum.bin';

$mime = 'application/octet-stream';
if (class_exists('finfo')) {
    $f = new finfo(FILEINFO_MIME_TYPE);
    $mime = $f->file($full) ?: $mime;
}

header('Content-Type: ' . $mime);
header('Content-Disposition: attachment; filename="' . str_replace('"', '', $name) . '"');
header('Content-Length: ' . (string) filesize($full));
readfile($full);
exit;
