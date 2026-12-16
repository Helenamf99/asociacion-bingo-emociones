CREATE TABLE IF NOT EXISTS usuarios (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_usuarios_email UNIQUE (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS partidas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id BIGINT UNSIGNED NOT NULL,
    modo ENUM('simple', 'mixto') NOT NULL,
    emotion_slug VARCHAR(50) NOT NULL,
    second_emotion_slug VARCHAR(50) DEFAULT NULL,
    themes TEXT DEFAULT NULL,
    estado ENUM('active', 'completed') NOT NULL DEFAULT 'active',
    ronda TINYINT UNSIGNED NOT NULL DEFAULT 0,
    total_sorteo TINYINT UNSIGNED NOT NULL DEFAULT 9,
    linea BOOLEAN NOT NULL DEFAULT FALSE,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    request_id CHAR(36) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_partidas_usuario
        FOREIGN KEY (usuario_id)
        REFERENCES usuarios(id)
        ON DELETE CASCADE,

    CONSTRAINT uq_partidas_usuario_request
        UNIQUE (usuario_id, request_id),

    CONSTRAINT chk_partidas_total_sorteo
        CHECK (total_sorteo BETWEEN 9 AND 15)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS partida_canciones (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    partida_id BIGINT UNSIGNED NOT NULL,
    cancion_id VARCHAR(100) NOT NULL,
    titulo VARCHAR(255) NOT NULL,
    artista VARCHAR(255) NOT NULL,
    audio_path TEXT DEFAULT NULL,
    theme_slug VARCHAR(100) NOT NULL,
    emotion_slug VARCHAR(100) NOT NULL,
    posicion TINYINT UNSIGNED DEFAULT NULL,
    posicion_sorteo TINYINT UNSIGNED NOT NULL,
    sorteada BOOLEAN NOT NULL DEFAULT FALSE,
    marcada BOOLEAN NOT NULL DEFAULT FALSE,

    CONSTRAINT fk_canciones_partida
        FOREIGN KEY (partida_id)
        REFERENCES partidas(id)
        ON DELETE CASCADE,

    CONSTRAINT uq_partida_posicion
        UNIQUE (partida_id, posicion),

    CONSTRAINT uq_partida_sorteo
        UNIQUE (partida_id, posicion_sorteo),

    CONSTRAINT uq_partida_cancion
        UNIQUE (partida_id, cancion_id),

    CONSTRAINT chk_posicion_carton
        CHECK (posicion IS NULL OR posicion BETWEEN 0 AND 8),

    CONSTRAINT chk_posicion_sorteo
        CHECK (posicion_sorteo BETWEEN 1 AND 15)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
