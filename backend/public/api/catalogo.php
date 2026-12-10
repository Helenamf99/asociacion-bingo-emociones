<?php

require_once '/var/www/lib/canciones_prueba.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);

    echo json_encode([
        'ok' => false,
        'error' => [
            'code' => 'METHOD_NOT_ALLOWED',
            'message' => 'Metodo no permitido'
        ]
    ]);

    exit;
}

echo json_encode([
    'ok' => true,
    'data' => $canciones
], JSON_UNESCAPED_UNICODE);