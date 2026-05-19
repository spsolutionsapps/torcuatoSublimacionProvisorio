<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function submission_insert_contact(
    string $nombre,
    string $email,
    string $telefono,
    string $consulta
): int {
    $pdo = db();
    $stmt = $pdo->prepare(
        'INSERT INTO submissions (type, nombre, email, telefono, consulta, cv_original_name, cv_stored_path, archived, created_at)
         VALUES (\'contact\', ?, ?, ?, ?, NULL, NULL, 0, ?)'
    );
    $stmt->execute([
        $nombre,
        $email,
        $telefono,
        $consulta,
        gmdate('c'),
    ]);

    return (int) $pdo->lastInsertId();
}

/**
 * @return array{id: int, stored_path: string}
 */
function submission_insert_cv(
    string $nombre,
    string $email,
    string $telefono,
    ?string $mensaje,
    string $storedPath,
    string $originalName
): array {
    $pdo = db();
    $stmt = $pdo->prepare(
        'INSERT INTO submissions (type, nombre, email, telefono, consulta, cv_original_name, cv_stored_path, archived, created_at)
         VALUES (\'cv\', ?, ?, ?, ?, ?, ?, 0, ?)'
    );
    $stmt->execute([
        $nombre,
        $email,
        $telefono,
        $mensaje,
        $originalName,
        $storedPath,
        gmdate('c'),
    ]);

    return ['id' => (int) $pdo->lastInsertId(), 'stored_path' => $storedPath];
}
