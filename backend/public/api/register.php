<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');
    $datos = leer_json();

    $nombre = trim((string) ($datos['nombre'] ?? $datos['alias'] ?? ''));
    $email = mb_strtolower(trim((string) ($datos['email'] ?? '')));
    $password = (string) ($datos['password'] ?? '');

    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 100) {
        throw new ErrorApi(422, 'INVALID_NAME', 'El nombre debe tener entre 2 y 100 caracteres');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        throw new ErrorApi(422, 'INVALID_EMAIL', 'El correo electrónico no es válido');
    }

    if (strlen($password) < 6 || strlen($password) > 128) {
        throw new ErrorApi(422, 'INVALID_PASSWORD', 'La contraseña debe tener al menos 6 caracteres');
    }

    $pdo = db();
    $stmtExiste = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
    $stmtExiste->execute(['email' => $email]);
    if ($stmtExiste->fetch()) {
        throw new ErrorApi(422, 'EMAIL_EXISTS', 'Ya existe una cuenta registrada con ese correo');
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password_hash) VALUES (:nombre, :email, :hash)'
        );
        $stmt->execute([
            'nombre' => $nombre,
            'email' => $email,
            'hash' => $hash,
        ]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            throw new ErrorApi(422, 'EMAIL_EXISTS', 'Ya existe una cuenta registrada con ese correo');
        }
        throw $e;
    }

    $userId = (int) $pdo->lastInsertId();
    $csrf = abrir_sesion_usuario($userId);

    responder_json([
        'user' => [
            'id' => $userId,
            'nombre' => $nombre,
            'email' => $email,
        ],
        'csrf_token' => $csrf,
    ], 201);
});
