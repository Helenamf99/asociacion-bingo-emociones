<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');
    $usuario = exigir_sesion();
    exigir_csrf();

    $datos = leer_json();
    $id = $datos['id'] ?? null;
    $version = $datos['version'] ?? null;

    if (!is_int($id) || $id <= 0 || !is_int($version) || $version <= 0) {
        throw new ErrorApi(422, 'INVALID_PAYLOAD', 'Debes indicar id y version válidos');
    }

    responder_json(avanzar_sorteo_usuario($usuario['id'], $id, $version));
});
