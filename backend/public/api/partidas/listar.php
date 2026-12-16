<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('GET');
    $usuario = exigir_sesion();
    responder_json(listar_partidas_usuario($usuario['id']));
});
