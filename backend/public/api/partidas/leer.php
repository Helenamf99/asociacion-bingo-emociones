<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('GET');
    $usuario = exigir_sesion();

    $rawId = $_GET['id'] ?? '';
    if (!is_string($rawId) || !ctype_digit($rawId) || (int) $rawId <= 0) {
        throw new ErrorApi(404, 'GAME_NOT_FOUND', 'Partida no encontrada');
    }

    responder_json(leer_partida_usuario($usuario['id'], (int) $rawId));
});
