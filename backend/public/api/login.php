<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');
    $datos = leer_json();

    $email = mb_strtolower(trim((string) ($datos['email'] ?? '')));
    $password = (string) ($datos['password'] ?? '');

    if ($email === '' || $password === '') {
        throw new ErrorApi(401, 'INVALID_CREDENTIALS', 'Correo o contraseña incorrectos');
    }

    $stmt = db()->prepare(
        'SELECT id, nombre, email, password_hash FROM usuarios WHERE email = :email LIMIT 1'
    );
    $stmt->execute(['email' => $email]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($password, (string) $usuario['password_hash'])) {
        throw new ErrorApi(401, 'INVALID_CREDENTIALS', 'Correo o contraseña incorrectos');
    }

    $csrf = abrir_sesion_usuario((int) $usuario['id']);

    responder_json([
        'user' => [
            'id' => (int) $usuario['id'],
            'nombre' => $usuario['nombre'],
            'email' => $usuario['email'],
        ],
        'csrf_token' => $csrf,
    ]);
});
