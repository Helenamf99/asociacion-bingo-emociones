<?php
declare(strict_types=1);

require_once '/var/www/lib/bootstrap.php';
require_once '/var/www/lib/canciones_prueba.php';

function escapar(mixed $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

function generar_uuid_v4(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function renderizar_casilla_preview(array $cancion, int $pos): string
{
    $titulo = escapar($cancion['title'] ?? '');
    $artista = escapar($cancion['artist'] ?? '');
    $tema = escapar(TEMAS[$cancion['theme_slug'] ?? ''] ?? ($cancion['theme_slug'] ?? ''));
    $emocionSlug = (string) ($cancion['emotion_slug'] ?? '');
    $emocionNombre = escapar(nombre_emocion($emocionSlug));
    $color = escapar(color_emocion($emocionSlug));

    return <<<HTML
    <div class="casilla" style="border-top: 4px solid $color;">
        <span class="pos">Casilla #$pos</span>
        <h3>$titulo</h3>
        <p class="artista">$artista</p>
        <p class="meta"><span class="badge" style="background:$color;">$emocionNombre</span> · $tema</p>
    </div>
HTML;
}

iniciar_sesion_segura();
$usuario = usuario_actual();
$mensajeError = '';
$mensajeOk = '';
$catalogo = [];
$catalogoError = '';

try {
    $catalogo = obtener_catalogo();
} catch (ErrorApi $e) {
    $catalogoError = $e->getMessage();
}

// Procesar acciones POST del formulario PHP/HTML usando exactamente las mismas reglas de servidor.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $accion = (string) ($_POST['accion'] ?? '');

    try {
        if ($accion === 'login') {
            $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');
            $stmt = db()->prepare('SELECT id, password_hash FROM usuarios WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $email]);
            $u = $stmt->fetch();
            if (!$u || !password_verify($password, (string) $u['password_hash'])) {
                throw new ErrorApi(401, 'INVALID_CREDENTIALS', 'Correo o contraseña incorrectos');
            }
            abrir_sesion_usuario((int) $u['id']);
            header('Location: /php/carton.php');
            exit;
        }

        if ($accion === 'register') {
            $nombre = trim((string) ($_POST['nombre'] ?? ''));
            $email = mb_strtolower(trim((string) ($_POST['email'] ?? '')));
            $password = (string) ($_POST['password'] ?? '');

            if (mb_strlen($nombre) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
                throw new ErrorApi(422, 'INVALID_REGISTER', 'Nombre (>=2), correo válido y contraseña (>=6) requeridos');
            }
            $pdo = db();
            $stmtExiste = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
            $stmtExiste->execute(['email' => $email]);
            if ($stmtExiste->fetch()) {
                throw new ErrorApi(422, 'EMAIL_EXISTS', 'Ya existe una cuenta con ese correo');
            }
            $stmtIns = $pdo->prepare('INSERT INTO usuarios (nombre, email, password_hash) VALUES (:n, :e, :h)');
            $stmtIns->execute([
                'n' => $nombre,
                'e' => $email,
                'h' => password_hash($password, PASSWORD_DEFAULT),
            ]);
            abrir_sesion_usuario((int) $pdo->lastInsertId());
            header('Location: /php/carton.php');
            exit;
        }

        if ($accion === 'logout') {
            $usuario = exigir_sesion();
            exigir_csrf((string) ($_POST['csrf_token'] ?? ''));
            cerrar_sesion();
            header('Location: /php/carton.php');
            exit;
        }

        if ($accion === 'crear') {
            $usuario = exigir_sesion();
            exigir_csrf((string) ($_POST['csrf_token'] ?? ''));
            $modo = (string) ($_POST['modo'] ?? 'simple');
            $emocion = (string) ($_POST['emotion'] ?? '');
            $segunda = trim((string) ($_POST['second_emotion'] ?? ''));
            $segunda = $segunda === '' ? null : $segunda;
            $temas = isset($_POST['themes']) && is_array($_POST['themes']) ? array_values($_POST['themes']) : [];
            $requestId = (string) ($_POST['request_id'] ?? generar_uuid_v4());

            if (!es_emocion_valida($emocion)) {
                throw new ErrorApi(422, 'INVALID_EMOTION', 'Selecciona una emoción válida');
            }
            if ($modo === 'mixto' && !es_emocion_valida($segunda)) {
                throw new ErrorApi(422, 'INVALID_SECOND_EMOTION', 'Selecciona una segunda emoción válida');
            }

            $res = crear_partida_usuario($usuario['id'], $modo, $emocion, $segunda, $temas, $requestId);
            header('Location: /php/carton.php?id=' . $res['partida']['id']);
            exit;
        }

        if ($accion === 'avanzar') {
            $usuario = exigir_sesion();
            exigir_csrf((string) ($_POST['csrf_token'] ?? ''));
            $id = (int) ($_POST['id'] ?? 0);
            $version = (int) ($_POST['version'] ?? 0);
            avanzar_sorteo_usuario($usuario['id'], $id, $version);
            header('Location: /php/carton.php?id=' . $id);
            exit;
        }

        if ($accion === 'marcar') {
            $usuario = exigir_sesion();
            exigir_csrf((string) ($_POST['csrf_token'] ?? ''));
            $id = (int) ($_POST['id'] ?? 0);
            $version = (int) ($_POST['version'] ?? 0);
            $pos = (int) ($_POST['posicion'] ?? -1);
            marcar_casilla_usuario($usuario['id'], $id, $version, $pos);
            header('Location: /php/carton.php?id=' . $id);
            exit;
        }
    } catch (ErrorApi $e) {
        $mensajeError = $e->getMessage();
    }
}

$usuario = usuario_actual();
$csrf = $usuario !== null ? obtener_csrf_token() : '';
$historial = $usuario !== null ? listar_partidas_usuario($usuario['id']) : [];
$partidaActiva = null;

if ($usuario !== null) {
    $idSolicitado = isset($_GET['id']) && ctype_digit((string) $_GET['id'])
        ? (int) $_GET['id']
        : ($historial[0]['id'] ?? 0);

    if ($idSolicitado > 0) {
        try {
            $partidaActiva = leer_partida_usuario($usuario['id'], $idSolicitado);
        } catch (ErrorApi $e) {
            $mensajeError = $e->getMessage();
        }
    }
}

// Conteo de canciones por emoción en el catálogo real para mostrar disponibilidad.
$conteosEmocion = [];
foreach (array_keys(EMOCIONES) as $slug) {
    $conteosEmocion[$slug] = 0;
}
foreach ($catalogo as $c) {
    $slug = $c['emotion_slug'] ?? '';
    if (isset($conteosEmocion[$slug])) {
        $conteosEmocion[$slug]++;
    }
}

$colorPrincipal = $partidaActiva ? color_emocion($partidaActiva['emotion_slug']) : '#0f766e';
$colorSecundario = ($partidaActiva && $partidaActiva['second_emotion_slug'])
    ? color_emocion($partidaActiva['second_emotion_slug'])
    : $colorPrincipal;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cartón de bingo musical · Vista PHP/HTML</title>
    <style>
        :root {
            --accent-1: <?= escapar($colorPrincipal) ?>;
            --accent-2: <?= escapar($colorSecundario) ?>;
        }
        * { box-sizing: border-box; }
        body {
            font-family: system-ui, -apple-system, sans-serif;
            margin: 0;
            background: #f1f5f9;
            color: #0f172a;
            line-height: 1.5;
        }
        .contenedor { max-width: 1020px; margin: 0 auto; padding: 1.25rem; }
        .cabecera {
            background: linear-gradient(135deg, var(--accent-1), var(--accent-2));
            color: #fff;
            padding: 1.25rem 1.5rem;
            border-radius: 14px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }
        .cabecera a { color: #fff; }
        .tarjeta {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1.25rem;
        }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; }
        .carton {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.75rem;
            margin-top: 1rem;
        }
        .casilla {
            border: 2px solid #cbd5e1;
            border-radius: 10px;
            padding: 0.9rem;
            background: #fff;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .casilla.marcada { background: #ecfdf5; border-color: #047857; }
        .casilla.sorteada { border-color: #b45309; background: #fffbeb; }
        .casilla h3 { margin: 0; font-size: 1rem; }
        .artista { margin: 0; color: #334155; font-size: 0.9rem; }
        .meta, .pos { margin: 0; font-size: 0.8rem; color: #475569; }
        .badge {
            display: inline-block;
            color: #fff;
            padding: 0.15rem 0.5rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .estado-txt { font-weight: 700; font-size: 0.85rem; margin-top: 0.25rem; }
        .btn {
            display: inline-block;
            padding: 0.55rem 1rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            background: var(--accent-1);
            color: #fff;
            text-decoration: none;
        }
        .btn-sec { background: #334155; }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .alerta {
            padding: 0.85rem 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-weight: 600;
        }
        .alerta-error { background: #fee2e2; color: #991b1b; border: 1px solid #f87171; }
        .alerta-ok { background: #dcfce7; color: #166534; border: 1px solid #4ade80; }
        .alerta-premio { background: #fef3c7; color: #92400e; border: 2px solid #f59e0b; }
        label { display: block; font-weight: 600; margin-top: 0.6rem; margin-bottom: 0.2rem; }
        input[type="text"], input[type="email"], input[type="password"], select {
            width: 100%; padding: 0.5rem; border: 1px solid #94a3b8; border-radius: 6px;
        }
        .chips { display: flex; flex-wrap: wrap; gap: 0.5rem; margin: 0.5rem 0; }
        .chip { display: inline-flex; align-items: center; gap: 0.35rem; background: #f8fafc; border: 1px solid #cbd5e1; padding: 0.3rem 0.6rem; border-radius: 999px; font-weight: 500; margin: 0; }
        .historial-lista { list-style: none; padding: 0; margin: 0; display: grid; gap: 0.5rem; }
        .historial-lista li { display: flex; justify-content: space-between; align-items: center; padding: 0.6rem 0.8rem; border: 1px solid #e2e8f0; border-radius: 8px; }
        @media (max-width: 640px) {
            .carton { grid-template-columns: 1fr; }
        }
        @media (prefers-reduced-motion: reduce) {
            * { transition: none !important; animation: none !important; }
        }
    </style>
</head>
<body>
<main class="contenedor">
    <header class="cabecera">
        <div>
            <h1 style="margin:0; font-size:1.5rem;">Bingo musical · Vista PHP/HTML</h1>
            <p style="margin:0.25rem 0 0; opacity:0.95;">Mismas reglas de servidor, sesión y persistencia que la interfaz React</p>
        </div>
        <div style="display:flex; gap:0.75rem; align-items:center; flex-wrap:wrap;">
            <a href="http://localhost:5174">Abrir interfaz React</a>
            <?php if ($usuario !== null): ?>
                <span>Sesión: <strong><?= escapar($usuario['nombre']) ?></strong></span>
                <form method="post" style="margin:0;">
                    <input type="hidden" name="accion" value="logout">
                    <input type="hidden" name="csrf_token" value="<?= escapar($csrf) ?>">
                    <button type="submit" class="btn btn-sec">Cerrar sesión</button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <?php if ($mensajeError !== ''): ?>
        <p class="alerta alerta-error" role="alert"><?= escapar($mensajeError) ?></p>
    <?php endif; ?>

    <?php if ($catalogoError !== ''): ?>
        <p class="alerta alerta-error" role="alert">Catálogo: <?= escapar($catalogoError) ?></p>
    <?php endif; ?>

    <?php if ($usuario === null): ?>
        <section class="grid-2">
            <form method="post" class="tarjeta">
                <h2>Iniciar sesión</h2>
                <input type="hidden" name="accion" value="login">
                <label for="login-email">Correo electrónico</label>
                <input id="login-email" name="email" type="email" required>
                <label for="login-pass">Contraseña</label>
                <input id="login-pass" name="password" type="password" required>
                <button type="submit" class="btn" style="margin-top:0.9rem;">Entrar</button>
            </form>

            <form method="post" class="tarjeta">
                <h2>Crear cuenta</h2>
                <input type="hidden" name="accion" value="register">
                <label for="reg-nombre">Nombre o alias</label>
                <input id="reg-nombre" name="nombre" type="text" required minlength="2">
                <label for="reg-email">Correo electrónico</label>
                <input id="reg-email" name="email" type="email" required>
                <label for="reg-pass">Contraseña (mín. 6 caracteres)</label>
                <input id="reg-pass" name="password" type="password" required minlength="6">
                <button type="submit" class="btn" style="margin-top:0.9rem;">Registrarse</button>
            </form>
        </section>

        <section class="tarjeta">
            <h2>Cartón de demostración 3 × 3 (array PHP con htmlspecialchars)</h2>
            <p>Inicia sesión o regístrate arriba para crear partidas reales y compartirlas con React.</p>
            <div class="carton">
                <?php foreach (array_slice($canciones, 0, 9) as $idx => $cancionDemo): ?>
                    <?= renderizar_casilla_preview($cancionDemo, $idx) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php else: ?>
        <?php if ($partidaActiva !== null): ?>
            <section class="tarjeta">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:0.75rem; align-items:center;">
                    <div>
                        <h2 style="margin:0;">Partida #<?= (int) $partidaActiva['id'] ?> · Modo <?= escapar($partidaActiva['modo']) ?></h2>
                        <p style="margin:0.3rem 0 0;">
                            <span class="badge" style="background:<?= escapar(color_emocion($partidaActiva['emotion_slug'])) ?>;">
                                <?= escapar(nombre_emocion($partidaActiva['emotion_slug'])) ?>
                            </span>
                            <?php if ($partidaActiva['second_emotion_slug']): ?>
                                +
                                <span class="badge" style="background:<?= escapar(color_emocion($partidaActiva['second_emotion_slug'])) ?>;">
                                    <?= escapar(nombre_emocion($partidaActiva['second_emotion_slug'])) ?>
                                </span>
                            <?php endif; ?>
                            · Ronda <strong><?= (int) $partidaActiva['ronda'] ?> de <?= (int) $partidaActiva['total_sorteo'] ?></strong>
                            · Versión <?= (int) $partidaActiva['version'] ?>
                            · Estado: <strong><?= $partidaActiva['estado'] === 'completed' ? 'Completada (Bingo)' : 'Activa' ?></strong>
                        </p>
                    </div>
                    <form method="post" style="margin:0;">
                        <input type="hidden" name="accion" value="avanzar">
                        <input type="hidden" name="csrf_token" value="<?= escapar($csrf) ?>">
                        <input type="hidden" name="id" value="<?= (int) $partidaActiva['id'] ?>">
                        <input type="hidden" name="version" value="<?= (int) $partidaActiva['version'] ?>">
                        <button
                            type="submit"
                            class="btn"
                            <?= ($partidaActiva['estado'] !== 'active' || $partidaActiva['ronda'] >= $partidaActiva['total_sorteo']) ? 'disabled' : '' ?>
                        >
                            Avanzar sorteo (siguiente canción)
                        </button>
                    </form>
                </div>

                <?php if ($partidaActiva['linea']): ?>
                    <p class="alerta alerta-premio" role="status" style="margin-top:1rem;">¡Línea horizontal cantada!</p>
                <?php endif; ?>
                <?php if ($partidaActiva['bingo']): ?>
                    <p class="alerta alerta-ok" role="status" style="margin-top:0.5rem;">¡BINGO! Todas las 9 casillas marcadas. Partida finalizada.</p>
                <?php endif; ?>

                <?php if ($partidaActiva['cancion_actual'] !== null): ?>
                    <?php $act = $partidaActiva['cancion_actual']; ?>
                    <div class="tarjeta" style="margin-top:1rem; background:#f8fafc;">
                        <strong>Canción actual (Ronda <?= (int) $partidaActiva['ronda'] ?>):</strong>
                        <?= escapar($act['title']) ?> — <?= escapar($act['artist']) ?>
                        (<?= escapar(nombre_emocion($act['emotion_slug'])) ?> · <?= escapar(TEMAS[$act['theme_slug']] ?? $act['theme_slug']) ?>)
                        <?= $act['en_carton'] ? '· Está en tu cartón' : '· No está en tu cartón' ?>
                    </div>
                <?php else: ?>
                    <p style="margin-top:1rem; color:#475569;">Pulsa «Avanzar sorteo» para sacar la primera canción.</p>
                <?php endif; ?>

                <div class="carton">
                    <?php foreach ($partidaActiva['carton'] as $casilla): ?>
                        <?php
                            $clase = 'casilla';
                            $estadoTxt = 'Sin salir';
                            if ($casilla['marcada']) {
                                $clase .= ' marcada';
                                $estadoTxt = 'Marcada ✓';
                            } elseif ($casilla['sorteada']) {
                                $clase .= ' sorteada';
                                $estadoTxt = '¡Ha salido! Lista para marcar';
                            }
                            $cColor = color_emocion($casilla['emotion_slug']);
                        ?>
                        <div class="<?= $clase ?>" style="border-top: 4px solid <?= escapar($cColor) ?>;">
                            <span class="pos">Casilla #<?= (int) $casilla['posicion'] ?></span>
                            <h3><?= escapar($casilla['title']) ?></h3>
                            <p class="artista"><?= escapar($casilla['artist']) ?></p>
                            <p class="meta">
                                <span class="badge" style="background:<?= escapar($cColor) ?>;"><?= escapar(nombre_emocion($casilla['emotion_slug'])) ?></span>
                                · <?= escapar(TEMAS[$casilla['theme_slug']] ?? $casilla['theme_slug']) ?>
                            </p>
                            <p class="estado-txt"><?= escapar($estadoTxt) ?></p>
                            <?php if (!$casilla['marcada'] && $partidaActiva['estado'] === 'active'): ?>
                                <form method="post" style="margin-top:0.35rem;">
                                    <input type="hidden" name="accion" value="marcar">
                                    <input type="hidden" name="csrf_token" value="<?= escapar($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $partidaActiva['id'] ?>">
                                    <input type="hidden" name="version" value="<?= (int) $partidaActiva['version'] ?>">
                                    <input type="hidden" name="posicion" value="<?= (int) $casilla['posicion'] ?>">
                                    <button type="submit" class="btn" <?= !$casilla['sorteada'] ? 'disabled' : '' ?>>
                                        Marcar casilla
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section class="grid-2">
            <form method="post" class="tarjeta">
                <h2>Nueva partida desde PHP/HTML</h2>
                <input type="hidden" name="accion" value="crear">
                <input type="hidden" name="csrf_token" value="<?= escapar($csrf) ?>">
                <input type="hidden" name="request_id" value="<?= escapar(generar_uuid_v4()) ?>">

                <label for="php-modo">Modo</label>
                <select id="php-modo" name="modo">
                    <option value="mixto" selected>Modo mix (5 + 4 casillas)</option>
                    <option value="simple">Modo simple (9 casillas)</option>
                </select>

                <label for="php-emo1">Emoción principal (12 emociones)</label>
                <select id="php-emo1" name="emotion">
                    <?php foreach (EMOCIONES as $slug => [$nombreEmo, $hex]): ?>
                        <?php $cnt = $conteosEmocion[$slug] ?? 0; ?>
                        <option value="<?= escapar($slug) ?>" <?= $slug === 'romanticismo' ? 'selected' : '' ?>>
                            <?= escapar($nombreEmo) ?> (<?= $cnt ?> canciones)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="php-emo2">Segunda emoción (solo modo mix)</label>
                <select id="php-emo2" name="second_emotion">
                    <option value="">-- Ninguna --</option>
                    <?php foreach (EMOCIONES as $slug => [$nombreEmo, $hex]): ?>
                        <?php $cnt = $conteosEmocion[$slug] ?? 0; ?>
                        <option value="<?= escapar($slug) ?>" <?= $slug === 'enfado' ? 'selected' : '' ?>>
                            <?= escapar($nombreEmo) ?> (<?= $cnt ?> canciones)
                        </option>
                    <?php endforeach; ?>
                </select>

                <fieldset style="margin-top:0.75rem; border:1px solid #cbd5e1; border-radius:8px;">
                    <legend>Temas opcionales (OR entre temas)</legend>
                    <div class="chips">
                        <?php foreach (TEMAS as $slug => $nombreTema): ?>
                            <label class="chip">
                                <input type="checkbox" name="themes[]" value="<?= escapar($slug) ?>">
                                <?= escapar($nombreTema) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>

                <button type="submit" class="btn" style="margin-top:0.9rem;">Crear partida</button>
            </form>

            <section class="tarjeta">
                <h2>Historial de partidas</h2>
                <?php if ($historial === []): ?>
                    <p>Todavía no has creado ninguna partida.</p>
                <?php else: ?>
                    <ul class="historial-lista">
                        <?php foreach ($historial as $h): ?>
                            <li>
                                <div>
                                    <strong>#<?= (int) $h['id'] ?></strong> ·
                                    <?= escapar(nombre_emocion($h['emotion_slug'])) ?>
                                    <?php if ($h['second_emotion_slug']): ?>
                                        + <?= escapar(nombre_emocion($h['second_emotion_slug'])) ?>
                                    <?php endif; ?>
                                    <br>
                                    <small>
                                        Ronda <?= (int) $h['ronda'] ?>/<?= (int) $h['total_sorteo'] ?> ·
                                        Marcadas: <?= (int) $h['marcadas'] ?>/9 ·
                                        <?= $h['bingo'] ? 'Bingo ✓' : ($h['linea'] ? 'Línea ✓' : 'En curso') ?>
                                    </small>
                                </div>
                                <a class="btn" href="/php/carton.php?id=<?= (int) $h['id'] ?>">Abrir</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </section>
    <?php endif; ?>
</main>
</body>
</html>
