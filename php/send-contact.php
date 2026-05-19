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

$raw = file_get_contents('php://input');
$input = json_decode($raw !== false && $raw !== '' ? $raw : '[]', true);

if (!is_array($input)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Solicitud inválida.']);
    exit;
}

$nombre = trim((string) ($input['nombre'] ?? ''));
$email = trim((string) ($input['email'] ?? ''));
$telefono = trim((string) ($input['telefono'] ?? ''));
$consulta = trim((string) ($input['consulta'] ?? ''));

$len = static function (string $s): int {
    return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s);
};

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

if ($consulta === '' || $len($consulta) > 5000) {
    echo json_encode(['ok' => false, 'message' => 'Escribí tu consulta (máx. 5000 caracteres).']);
    exit;
}

try {
    submission_insert_contact($nombre, $email, $telefono, $consulta);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo guardar el mensaje. Probá más tarde.']);
    exit;
}

$to = (string) ($config['mail_to'] ?? 'sebaspado@gmail.com');
$subject = 'Consulta web — Torcuato Sublimación';

$safeNombre = preg_replace('/[\r\n]+/', ' ', $nombre);
$safeConsulta = preg_replace('/[\r\n]{3,}/', "\n\n", $consulta);

$body = "Nombre y apellido: {$safeNombre}\n";
$body .= "Email: {$email}\n";
$body .= "Teléfono: {$telefono}\n\n";
$body .= "Consulta:\n{$safeConsulta}\n";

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

$sent = @mail($to, $subjectEncoded, $body, implode("\r\n", $headers));

if ($sent) {
    echo json_encode(['ok' => true, 'message' => '¡Enviado! Te respondemos pronto.']);
    exit;
}

echo json_encode([
    'ok' => true,
    'message' => 'Tu mensaje quedó registrado. El servidor no pudo enviar el correo automático; igual lo veremos en el panel.',
]);
