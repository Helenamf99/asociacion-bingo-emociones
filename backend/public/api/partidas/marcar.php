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
    $posicion = $datos['posicion'] ?? null;

    if (!is_int($id) || $id <= 0 || !is_int($version) || $version <= 0 || !is_int($posicion)) {
        throw new ErrorApi(422, 'INVALID_PAYLOAD', 'Debes indicar id, version y posicion válidos');
    }

    responder_json(marcar_casilla_usuario($usuario['id'], $id, $version, $posicion));
});
