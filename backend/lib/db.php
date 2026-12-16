<?php
declare(strict_types=1);

/**
 * Devuelve una conexión PDO compartida por petición hacia MariaDB.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'mariadb';
    $database = getenv('DB_NAME') ?: 'bingo';
    $user = getenv('DB_USER') ?: 'bingo_app';
    $password = getenv('DB_PASSWORD') ?: '';

    try {
        $pdo = new PDO(
            "mysql:host=$host;dbname=$database;charset=utf8mb4",
            $user,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (PDOException $error) {
        error_log('[bingo] MariaDB: ' . $error->getMessage());
        throw new ErrorApi(503, 'DB_UNAVAILABLE', 'La base de datos no está disponible');
    }

    return $pdo;
}
