<?php
declare(strict_types=1);

/**
 * Consulta en Supabase únicamente las canciones activas (RLS de solo lectura).
 */
function pedir_catalogo_supabase(): array
{
    $urlBase = rtrim((string) getenv('SUPABASE_URL'), '/');
    $clave = (string) getenv('SUPABASE_PUBLISHABLE_KEY');

    if ($urlBase === '' || $clave === '') {
        throw new ErrorApi(503, 'CATALOG_NOT_CONFIGURED', 'El catálogo no está configurado');
    }

    $consulta = http_build_query([
        'select' => 'id,title,artist,audio_path,theme_slug,emotion_slug,active',
        'active' => 'eq.true',
        'order' => 'id.asc',
    ]);

    $curl = curl_init("$urlBase/rest/v1/canciones?$consulta");
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => [
            'apikey: ' . $clave,
            'Authorization: Bearer ' . $clave,
            'Accept: application/json',
        ],
    ]);

    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);

    if ($body === false) {
        error_log('[bingo] Supabase sin respuesta: ' . $error);
        throw new ErrorApi(503, 'CATALOG_UNAVAILABLE', 'El catálogo no responde');
    }

    if ($status !== 200) {
        error_log("[bingo] Supabase respondió HTTP $status");
        throw new ErrorApi(503, 'CATALOG_UNAVAILABLE', 'El catálogo no está disponible');
    }

    $filas = json_decode($body, true);
    if (!is_array($filas) || ($filas !== [] && !array_is_list($filas))) {
        throw new ErrorApi(503, 'CATALOG_INVALID', 'El catálogo devolvió un formato inesperado');
    }

    return $filas;
}

/**
 * Normaliza una fila externa y descarta registros inválidos o inactivos.
 */
function normalizar_cancion(mixed $fila): ?array
{
    if (!is_array($fila) || ($fila['active'] ?? false) !== true) {
        return null;
    }

    $id = $fila['id'] ?? null;
    $title = $fila['title'] ?? null;
    $artist = $fila['artist'] ?? null;
    $theme = $fila['theme_slug'] ?? null;
    $emotion = $fila['emotion_slug'] ?? null;

    if (
        (!is_int($id) && !is_string($id)) ||
        !is_string($title) || trim($title) === '' ||
        !is_string($artist) || trim($artist) === '' ||
        !is_string($theme) || trim($theme) === '' ||
        !es_emocion_valida($emotion)
    ) {
        return null;
    }

    $audio = $fila['audio_path'] ?? null;
    $audioValido = is_string($audio) && preg_match('#^/audio/[a-z0-9-]+\.(mp3|ogg|wav)$#', $audio) === 1
        ? $audio
        : null;

    return [
        'id' => $id,
        'title' => $title,
        'artist' => $artist,
        'audio_path' => $audioValido,
        'theme_slug' => $theme,
        'emotion_slug' => $emotion,
        'active' => true,
    ];
}

function obtener_catalogo(): array
{
    $canciones = [];
    foreach (pedir_catalogo_supabase() as $fila) {
        $cancion = normalizar_cancion($fila);
        if ($cancion !== null) {
            $canciones[] = $cancion;
        }
    }

    return $canciones;
}
