<?php
declare(strict_types=1);

/**
 * Reglas puras del Bingo Musical (sin SQL ni HTTP).
 */

function normalizar_modo(mixed $modo): string
{
    if (!is_string($modo)) {
        throw new DomainException('El modo de juego es obligatorio');
    }

    return match ($modo) {
        'simple' => 'simple',
        'mix', 'mixto' => 'mixto',
        default => throw new DomainException('Modo de juego no válido (usa simple o mix)'),
    };
}

function filtrar_canciones(
    array $catalogo,
    string $emocion,
    array $temas = [],
    ?string $segundaEmocion = null
): array {
    $filtradas = [];
    $idsVistos = [];

    foreach ($catalogo as $cancion) {
        if (($cancion['active'] ?? false) !== true) {
            continue;
        }

        $id = (string) ($cancion['id'] ?? '');
        if ($id === '' || isset($idsVistos[$id])) {
            continue;
        }

        $emocionCancion = $cancion['emotion_slug'] ?? '';
        $coincideEmocion = ($emocionCancion === $emocion)
            || ($segundaEmocion !== null && $emocionCancion === $segundaEmocion);

        if (!$coincideEmocion) {
            continue;
        }

        if ($temas !== [] && !in_array($cancion['theme_slug'] ?? '', $temas, true)) {
            continue;
        }

        $idsVistos[$id] = true;
        $filtradas[] = $cancion;
    }

    return $filtradas;
}

function evaluar_disponibilidad(
    array $catalogo,
    string $modo,
    string $emocion,
    array $temas = [],
    ?string $segundaEmocion = null
): array {
    $modoNorm = normalizar_modo($modo);

    if ($modoNorm === 'simple') {
        $segundaEmocion = null;
    } else {
        if ($segundaEmocion === null || $segundaEmocion === '') {
            throw new DomainException('Debes seleccionar una segunda emoción en modo mix');
        }
        if ($segundaEmocion === $emocion) {
            throw new DomainException('Las dos emociones del modo mix deben ser diferentes');
        }
    }

    $elegibles = filtrar_canciones($catalogo, $emocion, $temas, $segundaEmocion);
    $total = count($elegibles);

    $primera = count(array_filter(
        $elegibles,
        static fn(array $c): bool => ($c['emotion_slug'] ?? '') === $emocion
    ));
    $segunda = $segundaEmocion !== null
        ? count(array_filter(
            $elegibles,
            static fn(array $c): bool => ($c['emotion_slug'] ?? '') === $segundaEmocion
        ))
        : 0;

    if ($modoNorm === 'simple') {
        $disponible = $total >= 9;
        $mensaje = $disponible
            ? "Hay $total canciones disponibles para crear el cartón (se necesitan 9)"
            : "No hay suficientes canciones de " . nombre_emocion($emocion) . " ($total de 9 necesarias)";

        return [
            'available' => $disponible,
            'total' => $total,
            'first_count' => $primera,
            'second_count' => 0,
            'message' => $mensaje,
        ];
    }

    $disponible = $primera >= 5 && $segunda >= 4;
    if ($disponible) {
        $mensaje = "Modo mix válido: $primera de " . nombre_emocion($emocion)
            . " y $segunda de " . nombre_emocion((string) $segundaEmocion);
    } elseif ($primera < 5) {
        $mensaje = "Faltan canciones de " . nombre_emocion($emocion)
            . " ($primera disponibles, se necesitan 5)";
    } else {
        $mensaje = "Faltan canciones de " . nombre_emocion((string) $segundaEmocion)
            . " ($segunda disponibles, se necesitan 4)";
    }

    return [
        'available' => $disponible,
        'total' => $total,
        'first_count' => $primera,
        'second_count' => $segunda,
        'message' => $mensaje,
    ];
}

/**
 * Construye el cartón 3x3 (posiciones 0..8) y el orden del sorteo (9..15 canciones).
 */
function construir_partida_canciones(
    array $catalogo,
    string $modo,
    string $emocion,
    array $temas = [],
    ?string $segundaEmocion = null,
    ?int $totalSorteoObjetivo = null
): array {
    $modoNorm = normalizar_modo($modo);
    $disp = evaluar_disponibilidad($catalogo, $modoNorm, $emocion, $temas, $segundaEmocion);

    if (!$disp['available']) {
        throw new DomainException($disp['message']);
    }

    $elegibles = filtrar_canciones($catalogo, $emocion, $temas, $modoNorm === 'mixto' ? $segundaEmocion : null);

    if ($modoNorm === 'simple') {
        $pool = $elegibles;
        shuffle($pool);
        $carton = array_slice($pool, 0, 9);
        $sobrantes = array_slice($pool, 9);
    } else {
        $grupo1 = array_values(array_filter(
            $elegibles,
            static fn(array $c): bool => ($c['emotion_slug'] ?? '') === $emocion
        ));
        $grupo2 = array_values(array_filter(
            $elegibles,
            static fn(array $c): bool => ($c['emotion_slug'] ?? '') === $segundaEmocion
        ));
        shuffle($grupo1);
        shuffle($grupo2);

        $carton = array_merge(array_slice($grupo1, 0, 5), array_slice($grupo2, 0, 4));
        shuffle($carton);

        $sobrantes = array_merge(array_slice($grupo1, 5), array_slice($grupo2, 4));
        shuffle($sobrantes);
    }

    $maxSorteo = min(15, count($elegibles));
    if ($totalSorteoObjetivo === null) {
        $totalSorteo = $maxSorteo > 9 ? random_int(9, $maxSorteo) : 9;
    } else {
        if ($totalSorteoObjetivo < 9 || $totalSorteoObjetivo > 15 || $totalSorteoObjetivo > $maxSorteo) {
            throw new DomainException("El tamaño del sorteo debe estar entre 9 y $maxSorteo canciones");
        }
        $totalSorteo = $totalSorteoObjetivo;
    }

    $asignadas = [];
    foreach ($carton as $pos => $cancion) {
        $asignadas[] = [
            'cancion' => $cancion,
            'posicion' => $pos,
        ];
    }

    $extrasNecesarias = $totalSorteo - 9;
    foreach (array_slice($sobrantes, 0, $extrasNecesarias) as $cancionExtra) {
        $asignadas[] = [
            'cancion' => $cancionExtra,
            'posicion' => null,
        ];
    }

    // Orden aleatorio del sorteo (incluye obligatoriamente las 9 del cartón).
    $ordenSorteo = $asignadas;
    shuffle($ordenSorteo);

    $resultado = [];
    foreach ($ordenSorteo as $idx => $item) {
        $c = $item['cancion'];
        $resultado[] = [
            'cancion_id' => (string) $c['id'],
            'titulo' => (string) $c['title'],
            'artista' => (string) $c['artist'],
            'audio_path' => $c['audio_path'] ?? null,
            'theme_slug' => (string) $c['theme_slug'],
            'emotion_slug' => (string) $c['emotion_slug'],
            'posicion' => $item['posicion'],
            'posicion_sorteo' => $idx + 1,
        ];
    }

    return [
        'total_sorteo' => $totalSorteo,
        'canciones' => $resultado,
    ];
}

/**
 * Detecta línea horizontal (0-1-2, 3-4-5 o 6-7-8). Diagonales y columnas NO cuentan.
 */
function detectar_linea(array $marcasPorPosicion): bool
{
    $filas = [
        [0, 1, 2],
        [3, 4, 5],
        [6, 7, 8],
    ];

    foreach ($filas as $fila) {
        if (
            ($marcasPorPosicion[$fila[0]] ?? false) === true &&
            ($marcasPorPosicion[$fila[1]] ?? false) === true &&
            ($marcasPorPosicion[$fila[2]] ?? false) === true
        ) {
            return true;
        }
    }

    return false;
}

/**
 * Detecta bingo cuando las 9 casillas válidas del cartón (0..8) están marcadas.
 */
function detectar_bingo(array $marcasPorPosicion): bool
{
    for ($pos = 0; $pos <= 8; $pos++) {
        if (($marcasPorPosicion[$pos] ?? false) !== true) {
            return false;
        }
    }

    return true;
}

/**
 * Valida si una casilla del cartón puede marcarse y calcula línea/bingo resultantes.
 */
function validar_y_aplicar_marca(
    string $estadoPartida,
    int $ronda,
    array $canciones,
    int $posicion
): array {
    if ($estadoPartida !== 'active') {
        throw new DomainException('La partida ya ha terminado; no se puede modificar tras el bingo');
    }

    if ($posicion < 0 || $posicion > 8) {
        throw new DomainException('La posición debe estar entre 0 y 8');
    }

    $objetivo = null;
    $marcasPorPosicion = array_fill(0, 9, false);

    foreach ($canciones as $c) {
        if ($c['posicion'] === null) {
            continue;
        }
        $pos = (int) $c['posicion'];
        if ($pos >= 0 && $pos <= 8) {
            $marcasPorPosicion[$pos] = (bool) $c['marcada'];
        }
        if ($pos === $posicion) {
            $objetivo = $c;
        }
    }

    if ($objetivo === null) {
        throw new DomainException('No existe ninguna canción en esa casilla del cartón');
    }

    if ((bool) $objetivo['marcada'] === true) {
        throw new DomainException('Esa casilla ya ha sido marcada');
    }

    if ($ronda < 1 || (int) $objetivo['posicion_sorteo'] > $ronda) {
        throw new DomainException('Esa canción todavía no ha salido en el sorteo');
    }

    $marcasPorPosicion[$posicion] = true;
    $linea = detectar_linea($marcasPorPosicion);
    $bingo = detectar_bingo($marcasPorPosicion);

    return [
        'linea' => $linea,
        'bingo' => $bingo,
        'estado' => $bingo ? 'completed' : 'active',
    ];
}
