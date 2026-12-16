<?php
declare(strict_types=1);

/**
 * Gestiona sesiones HTTP seguras (cookie HttpOnly + SameSite=Lax) y tokens CSRF.
 */
function iniciar_sesion_segura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name('BINGOSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);

    session_start();
}

function usuario_actual(): ?array
{
    iniciar_sesion_segura();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !(is_string($userId) && ctype_digit($userId))) {
        return null;
    }

    $userId = (int) $userId;
    if ($userId <= 0) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, nombre, email, created_at FROM usuarios WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $userId]);
    $usuario = $stmt->fetch();

    if (!$usuario) {
        unset($_SESSION['user_id']);
        return null;
    }

    return [
        'id' => (int) $usuario['id'],
        'nombre' => $usuario['nombre'],
        'email' => $usuario['email'],
        'created_at' => $usuario['created_at'],
    ];
}

function exigir_sesion(): array
{
    $usuario = usuario_actual();
    if ($usuario === null) {
        throw new ErrorApi(401, 'UNAUTHORIZED', 'Debes iniciar sesión para realizar esta acción');
    }

    return $usuario;
}

function obtener_csrf_token(): string
{
    iniciar_sesion_segura();

    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function exigir_csrf(?string $tokenFormulario = null): void
{
    iniciar_sesion_segura();

    $tokenSesion = $_SESSION['csrf_token'] ?? '';
    $tokenRecibido = $tokenFormulario ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');

    if (
        !is_string($tokenSesion) || $tokenSesion === '' ||
        !is_string($tokenRecibido) || $tokenRecibido === '' ||
        !hash_equals($tokenSesion, $tokenRecibido)
    ) {
        throw new ErrorApi(403, 'INVALID_CSRF', 'Token CSRF inválido o ausente');
    }
}

function abrir_sesion_usuario(int $userId): string
{
    iniciar_sesion_segura();
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return $_SESSION['csrf_token'];
}

function cerrar_sesion(): void
{
    iniciar_sesion_segura();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'] ?? '',
                'secure' => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?? 'Lax',
            ]
        );
    }

    session_destroy();
}
