<?php
declare(strict_types=1);

/**
 * Persistencia de partidas en MariaDB compartida por la API JSON y la vista PHP/HTML.
 */

function formatear_partida(array $filaPartida, array $filasCanciones): array
{
    $temas = json_decode((string) ($filaPartida['themes'] ?? '[]'), true);
    if (!is_array($temas)) {
        $temas = [];
    }

    $ronda = (int) $filaPartida['ronda'];
    $carton = [];
    $sorteadas = [];
    $cancionActual = null;
    $marcadasCount = 0;

    foreach ($filasCanciones as $c) {
        $posCarton = $c['posicion'] !== null ? (int) $c['posicion'] : null;
        $posSorteo = (int) $c['posicion_sorteo'];
        $sorteada = (bool) $c['sorteada'] || ($ronda >= 1 && $posSorteo <= $ronda);
        $marcada = (bool) $c['marcada'];

        $itemBase = [
            'id' => (int) $c['id'],
            'cancion_id' => $c['cancion_id'],
            'title' => $c['titulo'],
            'artist' => $c['artista'],
            'audio_path' => $c['audio_path'],
            'theme_slug' => $c['theme_slug'],
            'emotion_slug' => $c['emotion_slug'],
            'posicion' => $posCarton,
            'sorteada' => $sorteada,
            'marcada' => $marcada,
        ];

        if ($posCarton !== null) {
            $carton[] = $itemBase;
            if ($marcada) {
                $marcadasCount++;
            }
        }

        if ($sorteada) {
            $itemSorteo = $itemBase + [
                'posicion_sorteo' => $posSorteo,
                'en_carton' => $posCarton !== null,
            ];
            $sorteadas[] = $itemSorteo;
            if ($posSorteo === $ronda) {
                $cancionActual = $itemSorteo;
            }
        }
    }

    usort($carton, static fn(array $a, array $b): int => ($a['posicion'] <=> $b['posicion']));
    usort($sorteadas, static fn(array $a, array $b): int => ($a['posicion_sorteo'] <=> $b['posicion_sorteo']));

    $bingo = $filaPartida['estado'] === 'completed' || $marcadasCount === 9;

    return [
        'id' => (int) $filaPartida['id'],
        'usuario_id' => (int) $filaPartida['usuario_id'],
        'modo' => $filaPartida['modo'],
        'emotion_slug' => $filaPartida['emotion_slug'],
        'second_emotion_slug' => $filaPartida['second_emotion_slug'],
        'themes' => $temas,
        'estado' => $filaPartida['estado'],
        'ronda' => $ronda,
        'total_sorteo' => (int) $filaPartida['total_sorteo'],
        'linea' => (bool) $filaPartida['linea'],
        'bingo' => $bingo,
        'marcadas' => $marcadasCount,
        'version' => (int) $filaPartida['version'],
        'request_id' => $filaPartida['request_id'],
        'created_at' => $filaPartida['created_at'],
        'updated_at' => $filaPartida['updated_at'],
        'cancion_actual' => $cancionActual,
        'sorteadas' => $sorteadas,
        'carton' => $carton,
    ];
}

function obtener_filas_partida(int $userId, int $partidaId): array
{
    $stmt = db()->prepare(
        'SELECT * FROM partidas WHERE id = :id AND usuario_id = :uid LIMIT 1'
    );
    $stmt->execute(['id' => $partidaId, 'uid' => $userId]);
    $partida = $stmt->fetch();

    if (!$partida) {
        throw new ErrorApi(404, 'GAME_NOT_FOUND', 'Partida no encontrada');
    }

    $stmtC = db()->prepare(
        'SELECT * FROM partida_canciones WHERE partida_id = :pid ORDER BY posicion_sorteo ASC'
    );
    $stmtC->execute(['pid' => $partidaId]);
    $canciones = $stmtC->fetchAll();

    return [$partida, $canciones];
}

function leer_partida_usuario(int $userId, int $partidaId): array
{
    [$partida, $canciones] = obtener_filas_partida($userId, $partidaId);
    return formatear_partida($partida, $canciones);
}

function listar_partidas_usuario(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT p.*,
                (SELECT COUNT(*) FROM partida_canciones pc WHERE pc.partida_id = p.id AND pc.posicion IS NOT NULL AND pc.marcada = 1) AS marcadas
         FROM partidas p
         WHERE p.usuario_id = :uid
         ORDER BY p.updated_at DESC, p.id DESC'
    );
    $stmt->execute(['uid' => $userId]);
    $filas = $stmt->fetchAll();

    $resultado = [];
    foreach ($filas as $f) {
        $temas = json_decode((string) ($f['themes'] ?? '[]'), true);
        $resultado[] = [
            'id' => (int) $f['id'],
            'modo' => $f['modo'],
            'emotion_slug' => $f['emotion_slug'],
            'second_emotion_slug' => $f['second_emotion_slug'],
            'themes' => is_array($temas) ? $temas : [],
            'estado' => $f['estado'],
            'ronda' => (int) $f['ronda'],
            'total_sorteo' => (int) $f['total_sorteo'],
            'linea' => (bool) $f['linea'],
            'bingo' => $f['estado'] === 'completed',
            'marcadas' => (int) $f['marcadas'],
            'version' => (int) $f['version'],
            'created_at' => $f['created_at'],
            'updated_at' => $f['updated_at'],
        ];
    }

    return $resultado;
}

function crear_partida_usuario(
    int $userId,
    string $modo,
    string $emocion,
    ?string $segundaEmocion,
    array $temas,
    string $requestId
): array {
    if (preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $requestId) !== 1) {
        throw new ErrorApi(422, 'INVALID_REQUEST_ID', 'El request_id debe ser un UUID válido');
    }

    $pdo = db();

    // Idempotencia: si el mismo request_id ya existe para este usuario, devolvemos la misma partida.
    $stmtDup = $pdo->prepare(
        'SELECT id FROM partidas WHERE usuario_id = :uid AND request_id = :rid LIMIT 1'
    );
    $stmtDup->execute(['uid' => $userId, 'rid' => $requestId]);
    $existente = $stmtDup->fetch();
    if ($existente) {
        return [
            'created' => false,
            'partida' => leer_partida_usuario($userId, (int) $existente['id']),
        ];
    }

    $catalogo = obtener_catalogo();

    try {
        $construida = construir_partida_canciones(
            $catalogo,
            $modo,
            $emocion,
            $temas,
            $segundaEmocion
        );
    } catch (DomainException $e) {
        throw new ErrorApi(422, 'GAME_RULES_REJECTED', $e->getMessage());
    }

    $modoNorm = normalizar_modo($modo);
    $segundaNorm = $modoNorm === 'mixto' ? $segundaEmocion : null;
    $temasJson = json_encode(array_values(array_unique($temas)), JSON_UNESCAPED_UNICODE);

    $pdo->beginTransaction();
    try {
        $stmtIns = $pdo->prepare(
            'INSERT INTO partidas
                (usuario_id, modo, emotion_slug, second_emotion_slug, themes, estado, ronda, total_sorteo, linea, version, request_id)
             VALUES
                (:uid, :modo, :emo, :emo2, :themes, \'active\', 0, :total, 0, 1, :rid)'
        );
        $stmtIns->execute([
            'uid' => $userId,
            'modo' => $modoNorm,
            'emo' => $emocion,
            'emo2' => $segundaNorm,
            'themes' => $temasJson,
            'total' => $construida['total_sorteo'],
            'rid' => $requestId,
        ]);

        $partidaId = (int) $pdo->lastInsertId();

        $stmtCancion = $pdo->prepare(
            'INSERT INTO partida_canciones
                (partida_id, cancion_id, titulo, artista, audio_path, theme_slug, emotion_slug, posicion, posicion_sorteo, sorteada, marcada)
             VALUES
                (:pid, :cid, :titulo, :artista, :audio, :tema, :emo, :pos, :sorteo, 0, 0)'
        );

        foreach ($construida['canciones'] as $c) {
            $stmtCancion->execute([
                'pid' => $partidaId,
                'cid' => $c['cancion_id'],
                'titulo' => $c['titulo'],
                'artista' => $c['artista'],
                'audio' => $c['audio_path'],
                'tema' => $c['theme_slug'],
                'emo' => $c['emotion_slug'],
                'pos' => $c['posicion'],
                'sorteo' => $c['posicion_sorteo'],
            ]);
        }

        $pdo->commit();

        return [
            'created' => true,
            'partida' => leer_partida_usuario($userId, $partidaId),
        ];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Si hubo condición de carrera con el mismo request_id, devolvemos la partida creada.
        if ($e->getCode() === '23000') {
            $stmtDup->execute(['uid' => $userId, 'rid' => $requestId]);
            $existenteRace = $stmtDup->fetch();
            if ($existenteRace) {
                return [
                    'created' => false,
                    'partida' => leer_partida_usuario($userId, (int) $existenteRace['id']),
                ];
            }
        }
        error_log('[bingo] Error creando partida: ' . $e->getMessage());
        throw new ErrorApi(500, 'GAME_CREATE_ERROR', 'No se pudo guardar la partida');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function avanzar_sorteo_usuario(int $userId, int $partidaId, int $version): array
{
    [$partida] = obtener_filas_partida($userId, $partidaId);

    if ((int) $partida['version'] !== $version) {
        throw new ErrorApi(409, 'VERSION_CONFLICT', 'La partida se actualizó en otro sitio. Estado recargado.');
    }

    if ($partida['estado'] !== 'active') {
        throw new ErrorApi(422, 'GAME_COMPLETED', 'La partida ya ha finalizado con Bingo');
    }

    $rondaActual = (int) $partida['ronda'];
    $totalSorteo = (int) $partida['total_sorteo'];
    if ($rondaActual >= $totalSorteo) {
        throw new ErrorApi(422, 'DRAW_FINISHED', 'Ya se han sorteado todas las canciones de la partida');
    }

    $nuevaRonda = $rondaActual + 1;
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmtUpd = $pdo->prepare(
            'UPDATE partidas
             SET ronda = :nueva_ronda, version = version + 1
             WHERE id = :id AND usuario_id = :uid AND version = :version AND estado = \'active\' AND ronda < total_sorteo'
        );
        $stmtUpd->execute([
            'nueva_ronda' => $nuevaRonda,
            'id' => $partidaId,
            'uid' => $userId,
            'version' => $version,
        ]);

        if ($stmtUpd->rowCount() === 0) {
            $pdo->rollBack();
            throw new ErrorApi(409, 'VERSION_CONFLICT', 'Conflicto de versión al avanzar el sorteo');
        }

        $stmtSong = $pdo->prepare(
            'UPDATE partida_canciones
             SET sorteada = 1
             WHERE partida_id = :pid AND posicion_sorteo <= :ronda'
        );
        $stmtSong->execute(['pid' => $partidaId, 'ronda' => $nuevaRonda]);

        $pdo->commit();
        return leer_partida_usuario($userId, $partidaId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function marcar_casilla_usuario(int $userId, int $partidaId, int $version, int $posicion): array
{
    [$partida, $canciones] = obtener_filas_partida($userId, $partidaId);

    if ((int) $partida['version'] !== $version) {
        throw new ErrorApi(409, 'VERSION_CONFLICT', 'La partida se actualizó en otro sitio. Estado recargado.');
    }

    try {
        $resultado = validar_y_aplicar_marca(
            (string) $partida['estado'],
            (int) $partida['ronda'],
            $canciones,
            $posicion
        );
    } catch (DomainException $e) {
        throw new ErrorApi(422, 'INVALID_MARK', $e->getMessage());
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmtUpd = $pdo->prepare(
            'UPDATE partidas
             SET version = version + 1, linea = :linea, estado = :estado
             WHERE id = :id AND usuario_id = :uid AND version = :version AND estado = \'active\''
        );
        $stmtUpd->execute([
            'linea' => $resultado['linea'] ? 1 : 0,
            'estado' => $resultado['estado'],
            'id' => $partidaId,
            'uid' => $userId,
            'version' => $version,
        ]);

        if ($stmtUpd->rowCount() === 0) {
            $pdo->rollBack();
            throw new ErrorApi(409, 'VERSION_CONFLICT', 'Conflicto de versión al marcar la casilla');
        }

        $stmtMark = $pdo->prepare(
            'UPDATE partida_canciones
             SET marcada = 1
             WHERE partida_id = :pid AND posicion = :pos AND marcada = 0'
        );
        $stmtMark->execute(['pid' => $partidaId, 'pos' => $posicion]);

        if ($stmtMark->rowCount() === 0) {
            $pdo->rollBack();
            throw new ErrorApi(409, 'VERSION_CONFLICT', 'La casilla cambió antes de confirmarse');
        }

        $pdo->commit();
        return leer_partida_usuario($userId, $partidaId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}
