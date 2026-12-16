<?php
declare(strict_types=1);

require_once __DIR__ . '/../../lib/bootstrap.php';

ejecutar_api(function (): void {
    exigir_metodo('POST');
    $datos = leer_json();

    $emocion = $datos['emotion'] ?? null;
    if (!es_emocion_valida($emocion)) {
        throw new ErrorApi(422, 'INVALID_EMOTION', 'Debes indicar una emoción válida');
    }

    $segundaEmocion = $datos['second_emotion'] ?? null;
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
            throw new ErrorApi(422, 'DUPLICATE_EMOTION', 'Debes seleccionar dos emociones diferentes');
        }
    } else {
        $segundaEmocion = null;
    }

    $temas = $datos['themes'] ?? [];
    if (!is_array($temas) || !array_is_list($temas)) {
        throw new ErrorApi(422, 'INVALID_THEMES', 'Los temas deben enviarse en forma de lista');
    }

    $catalogo = obtener_catalogo();
    $temasCatalogo = array_values(array_unique(array_column($catalogo, 'theme_slug')));

    foreach ($temas as $tema) {
        if (!es_tema_valido($tema, $temasCatalogo)) {
            throw new ErrorApi(422, 'UNKNOWN_THEME', 'Uno de los temas seleccionados no existe');
        }
    }

    try {
        $resultado = evaluar_disponibilidad(
            $catalogo,
            $modo,
            $emocion,
            array_values(array_unique($temas)),
            $segundaEmocion
        );
    } catch (DomainException $e) {
        throw new ErrorApi(422, 'INVALID_SELECTION', $e->getMessage());
    }

    responder_json($resultado);
});
