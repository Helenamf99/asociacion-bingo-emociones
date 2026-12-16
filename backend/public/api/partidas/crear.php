<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');
    $usuario = exigir_sesion();
    exigir_csrf();

    $datos = leer_json();

    $emocion = $datos['emotion'] ?? ($datos['emociones'][0] ?? null);
    if (!es_emocion_valida($emocion)) {
        throw new ErrorApi(422, 'INVALID_EMOTION', 'Debes seleccionar una emoción válida');
    }

    $segundaEmocion = $datos['second_emotion'] ?? ($datos['emociones'][1] ?? null);
    if ($segundaEmocion === '') {
        $segundaEmocion = null;
    }

    $modoEntrada = $datos['modo'] ?? ($segundaEmocion !== null ? 'mixto' : 'simple');
    try {
        $modo = normalizar_modo($modoEntrada);
    } catch (DomainException $e) {
        throw new ErrorApi(422, 'INVALID_MODE', $e->getMessage());
    }

    if ($modo === 'mixto') {
        if (!es_emocion_valida($segundaEmocion)) {
            throw new ErrorApi(422, 'INVALID_SECOND_EMOTION', 'Debes seleccionar una segunda emoción válida');
        }
        if ($segundaEmocion === $emocion) {
            throw new ErrorApi(422, 'DUPLICATE_EMOTION', 'Las dos emociones deben ser distintas');
        }
    } else {
        $segundaEmocion = null;
    }

    $temas = $datos['themes'] ?? [];
    if (!is_array($temas) || !array_is_list($temas)) {
        throw new ErrorApi(422, 'INVALID_THEMES', 'Los temas deben ser una lista');
    }

    $catalogo = obtener_catalogo();
    $temasCatalogo = array_values(array_unique(array_column($catalogo, 'theme_slug')));
    foreach ($temas as $tema) {
        if (!es_tema_valido($tema, $temasCatalogo)) {
            throw new ErrorApi(422, 'UNKNOWN_THEME', 'Tema no permitido');
        }
    }

    $requestId = trim((string) ($datos['request_id'] ?? ''));

    $res = crear_partida_usuario(
        $usuario['id'],
        $modo,
        $emocion,
        $segundaEmocion,
        array_values(array_unique($temas)),
        $requestId
    );

    responder_json($res['partida'], $res['created'] ? 201 : 200);
});
