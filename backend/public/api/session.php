<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('GET');
    $usuario = usuario_actual();

    if ($usuario === null) {
        responder_json([
            'authenticated' => false,
            'user' => null,
            'csrf_token' => null,
        ]);
    }

    responder_json([
        'authenticated' => true,
        'user' => $usuario,
        'csrf_token' => obtener_csrf_token(),
    ]);
});
