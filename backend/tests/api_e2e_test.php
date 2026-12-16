<?php
declare(strict_types=1);

/**
 * Pruebas HTTP de extremo a extremo contra la API PHP en ejecución.
 * Uso: php /var/www/tests/api_e2e_test.php [base_url]
 */

$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:80', '/');
$resultados = [];

final class ClienteHttp
{
    public array $cookies = [];

    public function peticion(string $metodo, string $ruta, ?array $body = null, ?string $csrf = null, ?string $rawBody = null): array
    {
        global $baseUrl;
        $ch = curl_init($baseUrl . $ruta);

        $headers = ['Accept: application/json'];
        if ($body !== null || $rawBody !== null) {
            $headers[] = 'Content-Type: application/json';
        }
        if ($csrf !== null) {
            $headers[] = 'X-CSRF-Token: ' . $csrf;
        }
        if ($this->cookies !== []) {
            $pares = [];
            foreach ($this->cookies as $k => $v) {
                $pares[] = "$k=$v";
            }
            $headers[] = 'Cookie: ' . implode('; ', $pares);
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 10,
        ];
        if ($rawBody !== null) {
            $opts[CURLOPT_POSTFIELDS] = $rawBody;
        } elseif ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body);
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        if ($raw === false) {
            throw new RuntimeException('Error cURL: ' . curl_error($ch));
        }

        $headerSize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $rawHeaders = substr($raw, 0, $headerSize);
        $rawResp = substr($raw, $headerSize);

        foreach (explode("\r\n", $rawHeaders) as $linea) {
            if (stripos($linea, 'Set-Cookie:') === 0) {
                $parte = trim(substr($linea, strlen('Set-Cookie:')));
                $par = explode(';', $parte, 2)[0];
                if (str_contains($par, '=')) {
                    [$nombre, $valor] = explode('=', $par, 2);
                    if ($valor === '' || stripos($parte, 'expires=Thu, 01-Jan-1970') !== false) {
                        unset($this->cookies[trim($nombre)]);
                    } else {
                        $this->cookies[trim($nombre)] = trim($valor);
                    }
                }
            }
        }

        return [
            'status' => $status,
            'json' => json_decode($rawResp, true),
            'raw' => $rawResp,
        ];
    }
}

function paso(string $nombre, callable $fn): void
{
    global $resultados;
    try {
        $detalle = $fn();
        $resultados[] = ['nombre' => $nombre, 'ok' => true, 'detalle' => $detalle];
    } catch (Throwable $e) {
        $resultados[] = ['nombre' => $nombre, 'ok' => false, 'detalle' => $e->getMessage()];
    }
}

function exigir(bool $cond, string $msg): void
{
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function uuid_v4(): string
{
    $d = random_bytes(16);
    $d[6] = chr((ord($d[6]) & 0x0f) | 0x40);
    $d[8] = chr((ord($d[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($d), 4));
}

$sufijo = bin2hex(random_bytes(4));
$emailA = "ana_$sufijo@test.local";
$emailB = "bruno_$sufijo@test.local";
$pass = 'ClaveSegura123!';

$cliA = new ClienteHttp();
$cliB = new ClienteHttp();
$csrfA = '';
$csrfB = '';
$partidaId = 0;

paso('GET /api/catalogo.php devuelve 200 y >=30 canciones activas; POST devuelve 405', function () use ($cliA): string {
    $r = $cliA->peticion('GET', '/api/catalogo.php');
    exigir($r['status'] === 200 && ($r['json']['ok'] ?? false) === true, 'Se esperaba 200 ok=true');
    $total = count($r['json']['data']);
    exigir($total >= 30, "Se esperaban >=30 canciones, llegaron $total");

    $rPost = $cliA->peticion('POST', '/api/catalogo.php', []);
    exigir($rPost['status'] === 405, "POST a catalogo.php debía devolver 405, devolvió {$rPost['status']}");
    return "$total canciones activas; POST=405";
});

paso('POST /api/disponibilidad.php valida emoción, mix, desconocida (422) y JSON inválido (400)', function () use ($cliA): string {
    $rMix = $cliA->peticion('POST', '/api/disponibilidad.php', [
        'modo' => 'mix',
        'emotion' => 'romanticismo',
        'second_emotion' => 'enfado',
        'themes' => [],
    ]);
    exigir($rMix['status'] === 200 && ($rMix['json']['data']['available'] ?? false) === true, 'Mix romanticismo+enfado debía ser disponible');

    $rSimple = $cliA->peticion('POST', '/api/disponibilidad.php', [
        'modo' => 'simple',
        'emotion' => 'calma',
        'themes' => [],
    ]);
    exigir($rSimple['status'] === 200 && ($rSimple['json']['data']['available'] ?? true) === false, 'Simple calma debía ser available=false');

    $r422 = $cliA->peticion('POST', '/api/disponibilidad.php', ['emotion' => 'feliz', 'themes' => []]);
    exigir($r422['status'] === 422, "Emoción desconocida debía devolver 422, devolvió {$r422['status']}");

    $r400 = $cliA->peticion('POST', '/api/disponibilidad.php', null, null, '"hola"');
    exigir($r400['status'] === 400, "JSON inválido debía devolver 400, devolvió {$r400['status']}");

    return "Mix OK ({$rMix['json']['data']['total']} canciones), calma=false, feliz=422, raw=400";
});

paso('Rutas privadas sin sesión devuelven 401', function () use ($cliA): string {
    foreach ([
        ['GET', '/api/partidas/listar.php', null],
        ['GET', '/api/partidas/leer.php?id=1', null],
        ['POST', '/api/partidas/crear.php', []],
        ['POST', '/api/partidas/avanzar.php', []],
        ['POST', '/api/partidas/marcar.php', []],
    ] as [$m, $u, $b]) {
        $r = $cliA->peticion($m, $u, $b);
        exigir($r['status'] === 401, "$m $u sin sesión devolvió {$r['status']}");
    }
    return 'Las 5 rutas privadas respondieron 401 sin sesión';
});

paso('Registro (201), duplicado (422), sesión (200), CSRF en logout (403/200) y bloqueo post-logout (401)', function () use ($cliA, $emailA, $pass, &$csrfA): string {
    $rReg = $cliA->peticion('POST', '/api/register.php', [
        'nombre' => 'Ana Prueba',
        'email' => $emailA,
        'password' => $pass,
    ]);
    exigir($rReg['status'] === 201, "Registro debía dar 201, dio {$rReg['status']}");
    $csrfA = $rReg['json']['data']['csrf_token'] ?? '';
    exigir($csrfA !== '', 'Falta csrf_token en registro');

    $rDup = $cliA->peticion('POST', '/api/register.php', [
        'nombre' => 'Ana Repetida',
        'email' => $emailA,
        'password' => $pass,
    ]);
    exigir($rDup['status'] === 422, "Email duplicado debía dar 422, dio {$rDup['status']}");

    $rSes = $cliA->peticion('GET', '/api/session.php');
    exigir($rSes['status'] === 200 && ($rSes['json']['data']['authenticated'] ?? false) === true, 'session.php debía estar autenticado');

    $rLogoutBad = $cliA->peticion('POST', '/api/logout.php', [], 'token-falso');
    exigir($rLogoutBad['status'] === 403, "Logout con CSRF inválido debía dar 403, dio {$rLogoutBad['status']}");

    $rLogoutOk = $cliA->peticion('POST', '/api/logout.php', [], $csrfA);
    exigir($rLogoutOk['status'] === 200, "Logout válido debía dar 200, dio {$rLogoutOk['status']}");

    $rPriv = $cliA->peticion('GET', '/api/partidas/listar.php');
    exigir($rPriv['status'] === 401, "Tras logout, ruta privada debía dar 401, dio {$rPriv['status']}");

    return '201 registro, 422 duplicado, 403 CSRF, 200 logout, 401 post-logout';
});

paso('Login inválido (401) y login válido (200)', function () use ($cliA, $emailA, $pass, &$csrfA): string {
    $rBad = $cliA->peticion('POST', '/api/login.php', ['email' => $emailA, 'password' => 'mal']);
    exigir($rBad['status'] === 401, "Login erróneo debía dar 401, dio {$rBad['status']}");

    $rOk = $cliA->peticion('POST', '/api/login.php', ['email' => $emailA, 'password' => $pass]);
    exigir($rOk['status'] === 200, "Login válido debía dar 200, dio {$rOk['status']}");
    $csrfA = $rOk['json']['data']['csrf_token'] ?? '';
    exigir($csrfA !== '', 'Falta csrf_token en login');
    return 'Login rechazó clave falsa (401) y abrió sesión válida (200)';
});

paso('Crear partida (201), idempotencia con request_id (200), rechazo sin CSRF (403) y regla insuficiente (422)', function () use ($cliA, &$csrfA, &$partidaId): string {
    $rid = uuid_v4();

    $rNoCsrf = $cliA->peticion('POST', '/api/partidas/crear.php', [
        'modo' => 'mix',
        'emotion' => 'romanticismo',
        'second_emotion' => 'enfado',
        'themes' => [],
        'request_id' => $rid,
    ]);
    exigir($rNoCsrf['status'] === 403, "Crear sin CSRF debía dar 403, dio {$rNoCsrf['status']}");

    $rInsuf = $cliA->peticion('POST', '/api/partidas/crear.php', [
        'modo' => 'simple',
        'emotion' => 'calma',
        'themes' => [],
        'request_id' => uuid_v4(),
    ], $csrfA);
    exigir($rInsuf['status'] === 422, "Partida sin canciones suficientes debía dar 422, dio {$rInsuf['status']}");

    $rCrear = $cliA->peticion('POST', '/api/partidas/crear.php', [
        'modo' => 'mix',
        'emotion' => 'romanticismo',
        'second_emotion' => 'enfado',
        'themes' => [],
        'request_id' => $rid,
    ], $csrfA);
    exigir($rCrear['status'] === 201, "Crear partida válida debía dar 201, dio {$rCrear['status']}");
    $partida = $rCrear['json']['data'];
    $partidaId = (int) $partida['id'];
    exigir(count($partida['carton']) === 9, 'Cartón debe tener 9 casillas');
    exigir($partida['ronda'] === 0 && $partida['version'] === 1, 'Estado inicial debe ser ronda=0, version=1');

    $rIdemp = $cliA->peticion('POST', '/api/partidas/crear.php', [
        'modo' => 'mix',
        'emotion' => 'romanticismo',
        'second_emotion' => 'enfado',
        'themes' => [],
        'request_id' => $rid,
    ], $csrfA);
    exigir($rIdemp['status'] === 200 && (int) $rIdemp['json']['data']['id'] === $partidaId, 'request_id repetido debía devolver la misma partida con 200');

    return "Partida #$partidaId creada (201) e idempotente (200)";
});

paso('Marcar antes del sorteo (422), conflicto de versión (409), sorteo, línea y bingo completo', function () use ($cliA, $csrfA, $partidaId): string {
    $rPrematuro = $cliA->peticion('POST', '/api/partidas/marcar.php', [
        'id' => $partidaId,
        'version' => 1,
        'posicion' => 0,
    ], $csrfA);
    exigir($rPrematuro['status'] === 422, "Marcar antes del sorteo debía dar 422, dio {$rPrematuro['status']}");

    $rStale = $cliA->peticion('POST', '/api/partidas/avanzar.php', [
        'id' => $partidaId,
        'version' => 999,
    ], $csrfA);
    exigir($rStale['status'] === 409, "Versión antigua debía dar 409, dio {$rStale['status']}");

    // Avanzar todas las rondas y luego marcar las 9 casillas en orden.
    $estado = $cliA->peticion('GET', "/api/partidas/leer.php?id=$partidaId")['json']['data'];
    while ($estado['ronda'] < $estado['total_sorteo']) {
        $rAv = $cliA->peticion('POST', '/api/partidas/avanzar.php', [
            'id' => $partidaId,
            'version' => $estado['version'],
        ], $csrfA);
        exigir($rAv['status'] === 200, "Avanzar falló con {$rAv['status']}");
        $estado = $rAv['json']['data'];
    }

    // Marcar casillas 0..8
    for ($pos = 0; $pos <= 8; $pos++) {
        $rMk = $cliA->peticion('POST', '/api/partidas/marcar.php', [
            'id' => $partidaId,
            'version' => $estado['version'],
            'posicion' => $pos,
        ], $csrfA);
        exigir($rMk['status'] === 200, "Marcar pos $pos falló con {$rMk['status']}");
        $estado = $rMk['json']['data'];

        if ($pos === 2) {
            exigir($estado['linea'] === true, 'Al marcar 0, 1, 2 debía detectarse línea');
        }
        if ($pos === 0) {
            $rRep = $cliA->peticion('POST', '/api/partidas/marcar.php', [
                'id' => $partidaId,
                'version' => $estado['version'],
                'posicion' => 0,
            ], $csrfA);
            exigir($rRep['status'] === 422, "Repetir marca debía dar 422, dio {$rRep['status']}");
        }
    }

    exigir($estado['bingo'] === true && $estado['estado'] === 'completed', 'Al marcar las 9 debía completarse con Bingo');

    $rPostBingo = $cliA->peticion('POST', '/api/partidas/marcar.php', [
        'id' => $partidaId,
        'version' => $estado['version'],
        'posicion' => 0,
    ], $csrfA);
    exigir($rPostBingo['status'] === 422, "Acción tras Bingo debía dar 422, dio {$rPostBingo['status']}");

    return "422 prematura, 409 versión, línea en 0-1-2, bingo completado en v{$estado['version']}";
});

paso('Historial propio y aislamiento entre usuarios (Usuario B recibe 404 en partida de Usuario A)', function () use ($cliA, $cliB, $emailB, $pass, &$csrfB, $partidaId): string {
    $rHist = $cliA->peticion('GET', '/api/partidas/listar.php');
    exigir($rHist['status'] === 200 && count($rHist['json']['data']) >= 1, 'Historial de Usuario A debe listar su partida');

    $rRegB = $cliB->peticion('POST', '/api/register.php', [
        'nombre' => 'Bruno Prueba',
        'email' => $emailB,
        'password' => $pass,
    ]);
    exigir($rRegB['status'] === 201, 'Registro Usuario B falló');
    $csrfB = $rRegB['json']['data']['csrf_token'];

    $rLeerAjena = $cliB->peticion('GET', "/api/partidas/leer.php?id=$partidaId");
    exigir($rLeerAjena['status'] === 404, "Usuario B leyendo partida de A debía dar 404, dio {$rLeerAjena['status']}");

    $rAvAjena = $cliB->peticion('POST', '/api/partidas/avanzar.php', ['id' => $partidaId, 'version' => 1], $csrfB);
    exigir($rAvAjena['status'] === 404, "Usuario B avanzando partida de A debía dar 404, dio {$rAvAjena['status']}");

    $rMkAjena = $cliB->peticion('POST', '/api/partidas/marcar.php', ['id' => $partidaId, 'version' => 1, 'posicion' => 0], $csrfB);
    exigir($rMkAjena['status'] === 404, "Usuario B marcando partida de A debía dar 404, dio {$rMkAjena['status']}");

    return 'Historial recuperado (200) y Usuario B bloqueado con 404 en leer/avanzar/marcar';
});

$fallos = 0;
foreach ($resultados as $r) {
    $tag = $r['ok'] ? 'PASS' : 'FAIL';
    if (!$r['ok']) {
        $fallos++;
    }
    echo "[$tag] {$r['nombre']} -> {$r['detalle']}\n";
}

echo "\nTotal E2E API: " . count($resultados) . " comprobaciones, $fallos fallos.\n";
exit($fallos > 0 ? 1 : 0);
