<?php
declare(strict_types=1);

/**
 * Excepción controlada para devolver respuestas JSON de error con status HTTP.
 */
final class ErrorApi extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly string $codigo,
        string $mensaje
    ) {
        parent::__construct($mensaje);
    }
}

function responder_json(mixed $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(
        ['ok' => true, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

function responder_error(int $status, string $codigo, string $mensaje): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(
        [
            'ok' => false,
            'error' => [
                'code' => $codigo,
                'message' => $mensaje,
            ],
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

function exigir_metodo(string $metodo): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== $metodo) {
        header('Allow: ' . $metodo);
        throw new ErrorApi(405, 'METHOD_NOT_ALLOWED', "Solo se admite el método $metodo");
    }
}

function leer_json(): array
{
    $bruto = file_get_contents('php://input');
    if ($bruto === false || trim($bruto) === '') {
        throw new ErrorApi(400, 'INVALID_JSON', 'El cuerpo debe ser un objeto JSON');
    }

    $datos = json_decode($bruto, true);
    if (!is_array($datos) || (array_is_list($datos) && $datos !== [])) {
        throw new ErrorApi(400, 'INVALID_JSON', 'Los datos enviados no son un objeto JSON válido');
    }

    return $datos;
}

function ejecutar_api(callable $endpoint): never
{
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');

    try {
        $endpoint();
        responder_error(500, 'NO_RESPONSE', 'El endpoint no generó respuesta');
    } catch (ErrorApi $e) {
        responder_error($e->status, $e->codigo, $e->getMessage());
    } catch (Throwable $e) {
        error_log('[bingo] ' . $e->getMessage());
        responder_error(500, 'SERVER_ERROR', 'Error interno del servidor');
    }
}
