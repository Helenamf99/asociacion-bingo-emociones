<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');

    if (usuario_actual() !== null) {
        exigir_csrf();
    }

    cerrar_sesion();

    responder_json(['logged_out' => true]);
});
