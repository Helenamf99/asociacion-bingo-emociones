<?php
declare(strict_types=1);

require_once __DIR__ . '/../lib/emociones.php';
require_once __DIR__ . '/../lib/juego.php';

$pruebas = [];

function registrar_prueba(string $nombre, callable $fn): void
{
    global $pruebas;
    try {
        $detalle = $fn();
        $pruebas[] = ['nombre' => $nombre, 'ok' => true, 'detalle' => $detalle];
    } catch (Throwable $e) {
        $pruebas[] = ['nombre' => $nombre, 'ok' => false, 'detalle' => $e->getMessage()];
    }
}

function assert_true(bool $condicion, string $mensaje): void
{
    if (!$condicion) {
        throw new RuntimeException($mensaje);
    }
}

function crear_catalogo_prueba(array $conteosPorEmocion, string $tema = 'amor'): array
{
    $lista = [];
    $id = 1;
    foreach ($conteosPorEmocion as $emocion => $cantidad) {
        for ($i = 0; $i < $cantidad; $i++) {
            $lista[] = [
                'id' => $id,
                'title' => "Canción $id ($emocion)",
                'artist' => "Artista $id",
                'audio_path' => null,
                'theme_slug' => $tema,
                'emotion_slug' => $emocion,
                'active' => true,
            ];
            $id++;
        }
    }
    return $lista;
}

// 1. Solo 8 canciones elegibles -> No se puede crear la partida
registrar_prueba('Solo 8 canciones elegibles rechaza creación', function (): string {
    $cat = crear_catalogo_prueba(['calma' => 8]);
    $disp = evaluar_disponibilidad($cat, 'simple', 'calma');
    assert_true($disp['available'] === false, 'Debería indicar available=false con 8 canciones');

    $lanzo = false;
    try {
        construir_partida_canciones($cat, 'simple', 'calma');
    } catch (DomainException $e) {
        $lanzo = true;
    }
    assert_true($lanzo, 'Debía lanzar DomainException con 8 canciones');
    return $disp['message'];
});

// 2. Mix: 4 calma + 10 energía -> Se rechaza: faltan canciones de calma
registrar_prueba('Mix 4 calma + 10 energía se rechaza', function (): string {
    $cat = crear_catalogo_prueba(['calma' => 4, 'energia' => 10]);
    $disp = evaluar_disponibilidad($cat, 'mix', 'calma', [], 'energia');
    assert_true($disp['available'] === false, 'Debería rechazarse mix con 4 de la primera emoción');

    $mensaje = '';
    try {
        construir_partida_canciones($cat, 'mix', 'calma', [], 'energia');
    } catch (DomainException $e) {
        $mensaje = $e->getMessage();
    }
    assert_true($mensaje !== '', 'Debía lanzar DomainException');
    return $mensaje;
});

// 3. Mix válido: 5 + 4 -> crea cartón 3x3 exacto (5 primera + 4 segunda) y sorteo 9..15 sin duplicados
registrar_prueba('Mix válido 5 + 4 construye cartón 3x3 y sorteo sin duplicados', function (): string {
    $cat = crear_catalogo_prueba(['romanticismo' => 6, 'enfado' => 6]);
    $res = construir_partida_canciones($cat, 'mix', 'romanticismo', [], 'enfado');
    assert_true($res['total_sorteo'] >= 9 && $res['total_sorteo'] <= 15, 'Sorteo fuera de rango 9..15');
    assert_true(count($res['canciones']) === $res['total_sorteo'], 'Total de canciones no coincide');

    $carton = array_values(array_filter($res['canciones'], static fn($c) => $c['posicion'] !== null));
    assert_true(count($carton) === 9, 'El cartón debe tener exactamente 9 casillas');

    $c1 = count(array_filter($carton, static fn($c) => $c['emotion_slug'] === 'romanticismo'));
    $c2 = count(array_filter($carton, static fn($c) => $c['emotion_slug'] === 'enfado'));
    assert_true($c1 === 5 && $c2 === 4, "Mix debía tener 5+4, tuvo $c1+$c2");

    $ids = array_column($res['canciones'], 'cancion_id');
    assert_true(count($ids) === count(array_unique($ids)), 'Hay canciones duplicadas en el sorteo');

    return "total_sorteo={$res['total_sorteo']}, cartón=5+4, sin duplicados";
});

// 4. Filtro de temas OR entre temas y AND con emoción
registrar_prueba('Filtro de temas OR entre temas y AND con emoción', function (): string {
    $cat = array_merge(
        crear_catalogo_prueba(['esperanza' => 5], 'amor'),
        crear_catalogo_prueba(['esperanza' => 4], 'superacion'),
        crear_catalogo_prueba(['esperanza' => 3], 'desamor')
    );
    // Reasignar IDs únicos
    foreach ($cat as $i => &$c) {
        $c['id'] = $i + 1;
    }
    unset($c);

    $filtradas = filtrar_canciones($cat, 'esperanza', ['amor', 'superacion']);
    assert_true(count($filtradas) === 9, 'Debía devolver 5+4=9 canciones');
    return '9 canciones elegibles con amor OR superacion y emoción esperanza';
});

// 5. Marcar antes del sorteo -> No se permite
registrar_prueba('Marcar antes del sorteo no se permite', function (): string {
    $cat = crear_catalogo_prueba(['calma' => 12]);
    $partida = construir_partida_canciones($cat, 'simple', 'calma', [], null, 12);
    $canciones = array_map(static function ($c) {
        $c['marcada'] = false;
        return $c;
    }, $partida['canciones']);

    $rechazado = false;
    try {
        validar_y_aplicar_marca('active', 0, $canciones, 0);
    } catch (DomainException $e) {
        $rechazado = true;
        $msg = $e->getMessage();
    }
    assert_true($rechazado, 'No debería permitir marcar en ronda 0');
    return $msg;
});

// 6. Marcas 0, 1 y 2 -> Línea horizontal
registrar_prueba('Marcas 0, 1 y 2 detectan línea horizontal', function (): string {
    $marcas = array_fill(0, 9, false);
    $marcas[0] = true;
    $marcas[1] = true;
    $marcas[2] = true;
    assert_true(detectar_linea($marcas) === true, '0, 1, 2 debe ser línea');
    assert_true(detectar_bingo($marcas) === false, '0, 1, 2 no debe ser bingo');
    return 'Línea horizontal detectada en fila 0-1-2';
});

// 7. Marcas 0, 4 y 8 -> No es línea (diagonal)
registrar_prueba('Marcas 0, 4 y 8 (diagonal) no es línea', function (): string {
    $marcas = array_fill(0, 9, false);
    $marcas[0] = true;
    $marcas[4] = true;
    $marcas[8] = true;
    assert_true(detectar_linea($marcas) === false, 'La diagonal 0, 4, 8 NO debe contar como línea');
    return 'Diagonal 0-4-8 rechazada correctamente como línea';
});

// 8. 9 casillas válidas marcadas -> Bingo y final de partida + bloqueo posterior
registrar_prueba('9 casillas válidas marcadas -> Bingo y final de partida', function (): string {
    $cat = crear_catalogo_prueba(['euforia' => 12]);
    $partida = construir_partida_canciones($cat, 'simple', 'euforia', [], null, 12);
    $canciones = array_map(static function ($c) {
        $c['marcada'] = ($c['posicion'] !== null && $c['posicion'] < 8);
        return $c;
    }, $partida['canciones']);

    // Ronda 12: todas las canciones ya han salido
    $res = validar_y_aplicar_marca('active', 12, $canciones, 8);
    assert_true($res['linea'] === true, 'Debe haber línea al completar todo');
    assert_true($res['bingo'] === true, 'Debe haber bingo al marcar las 9');
    assert_true($res['estado'] === 'completed', 'Estado debe pasar a completed');

    // Intentar marcar tras bingo debe fallar
    $bloqueado = false;
    try {
        validar_y_aplicar_marca('completed', 12, $canciones, 8);
    } catch (DomainException $e) {
        $bloqueado = true;
    }
    assert_true($bloqueado, 'No debe permitir acciones tras completar con Bingo');

    return 'Bingo detectado, estado=completed y acciones posteriores bloqueadas';
});

$fallos = 0;
foreach ($pruebas as $p) {
    $icono = $p['ok'] ? 'PASS' : 'FAIL';
    if (!$p['ok']) {
        $fallos++;
    }
    echo "[$icono] {$p['nombre']} -> {$p['detalle']}\n";
}

echo "\nTotal: " . count($pruebas) . " pruebas, $fallos fallos.\n";
exit($fallos > 0 ? 1 : 0);
