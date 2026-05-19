<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método no permitido.']);
    exit;
}

/** @var array<string, mixed> $config */
$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/inc/submissions.php';

$len = static function (string $s): int {
    return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
};

$nombre = trim((string) ($_POST['nombre'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$telefono = trim((string) ($_POST['telefono'] ?? ''));
$mensaje = trim((string) ($_POST['mensaje'] ?? ''));

if ($nombre === '' || $len($nombre) > 200) {
    echo json_encode(['ok' => false, 'message' => 'Completá nombre y apellido (máx. 200 caracteres).']);
    exit;
}

if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['ok' => false, 'message' => 'Ingresá un correo válido.']);
    exit;
}

if ($telefono === '' || $len($telefono) > 40) {
    echo json_encode(['ok' => false, 'message' => 'Completá tu teléfono (máx. 40 caracteres).']);
    exit;
}

if ($mensaje !== '' && $len($mensaje) > 2000) {
    echo json_encode(['ok' => false, 'message' => 'El mensaje es demasiado largo (máx. 2000 caracteres).']);
    exit;
}

if (!isset($_FILES['curriculum']) || !is_array($_FILES['curriculum'])) {
    echo json_encode(['ok' => false, 'message' => 'Adjuntá tu curriculum en PDF o Word.']);
    exit;
}

$file = $_FILES['curriculum'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    echo json_encode(['ok' => false, 'message' => 'No se pudo subir el archivo. Probá con otro archivo.']);
    exit;
}

$maxBytes = 5 * 1024 * 1024;
if (($file['size'] ?? 0) > $maxBytes || ($file['size'] ?? 0) <= 0) {
    echo json_encode(['ok' => false, 'message' => 'El archivo debe pesar menos de 5 MB.']);
    exit;
}

$origName = basename((string) ($file['name'] ?? 'cv.pdf'));
if ($len($origName) > 180) {
    $origName = substr($origName, 0, 180);
}

$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
$allowedExt = ['pdf', 'doc', 'docx'];
if (!in_array($ext, $allowedExt, true)) {
    echo json_encode(['ok' => false, 'message' => 'Formato permitido: PDF, DOC o DOCX.']);
    exit;
}

$mimeOk = true;
if (class_exists('finfo')) {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string) $file['tmp_name']) ?: '';
    $allowedMime = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];
    $mimeOk = in_array($mime, $allowedMime, true)
        || ($ext === 'docx' && $mime === 'application/zip');
}

if (!$mimeOk) {
    echo json_encode(['ok' => false, 'message' => 'El archivo no parece un PDF o Word válido.']);
    exit;
}

$uploadDir = realpath(__DIR__ . '/..') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'cvs';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$newBase = bin2hex(random_bytes(16)) . '.' . $ext;
$destFs = $uploadDir . DIRECTORY_SEPARATOR . $newBase;

if (!move_uploaded_file((string) $file['tmp_name'], $destFs)) {
    echo json_encode(['ok' => false, 'message' => 'No se pudo guardar el archivo en el servidor.']);
    exit;
}

$storedRelative = 'uploads/cvs/' . $newBase;
$mensajeDb = $mensaje !== '' ? $mensaje : null;

try {
    submission_insert_cv($nombre, $email, $telefono, $mensajeDb, $storedRelative, $origName);
} catch (Throwable $e) {
    @unlink($destFs);
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo registrar tu envío. Probá más tarde.']);
    exit;
}

$to = (string) ($config['mail_to'] ?? 'sebaspado@gmail.com');
$subject = 'Nuevo CV — Torcuato Sublimación';
$body = "Nombre: {$nombre}\nEmail: {$email}\nTeléfono: {$telefono}\nArchivo original: {$origName}\n";
if ($mensajeDb !== null) {
    $body .= "\nMensaje:\n{$mensajeDb}\n";
}

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$fromAddr = 'noreply@' . preg_replace('/^www\./', '', $host);
$replyTo = preg_replace('/[\r\n]/', '', $email);

$subjectEncoded = function_exists('mb_encode_mimeheader')
    ? mb_encode_mimeheader($subject, 'UTF-8', 'B', "\r\n")
    : $subject;

$headers = [
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'From: Torcuato Web <' . $fromAddr . '>',
    'Reply-To: ' . $replyTo,
    'X-Mailer: PHP/' . PHP_VERSION,
];

@mail($to, $subjectEncoded, $body, implode("\r\n", $headers));

echo json_encode(['ok' => true, 'message' => '¡Recibimos tu curriculum! Si encajás en lo que buscamos, te escribimos.']);
