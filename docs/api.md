# Documentación de la API HTTP

Todos los endpoints devuelven `Content-Type: application/json; charset=utf-8` y siguen el contrato:

- **Éxito**: `{"ok": true, "data": ...}`
- **Error**: `{"ok": false, "error": {"code": "...", "message": "..."}}`

Las rutas privadas exigen sesión activa (`401 UNAUTHORIZED` si falta) y los `POST` autenticados exigen cabecera `X-CSRF-Token` (`403 INVALID_CSRF` si falta o no coincide).

## Resumen de rutas

| Método | Ruta | Auth / CSRF | Códigos HTTP |
| --- | --- | --- | --- |
| `GET` | `/api/catalogo.php` | Pública | `200`, `405`, `503` |
| `POST` | `/api/disponibilidad.php` | Pública | `200`, `400`, `405`, `422`, `503` |
| `POST` | `/api/register.php` | Pública | `201`, `400`, `405`, `422` |
| `POST` | `/api/login.php` | Pública | `200`, `400`, `401`, `405` |
| `GET` | `/api/session.php` | Pública (lee sesión) | `200`, `405` |
| `POST` | `/api/logout.php` | CSRF si hay sesión | `200`, `403`, `405` |
| `POST` | `/api/partidas/crear.php` | Sesión + CSRF | `201`, `200`, `400`, `401`, `403`, `422` |
| `GET` | `/api/partidas/listar.php` | Sesión | `200`, `401`, `405` |
| `GET` | `/api/partidas/leer.php?id=...` | Sesión | `200`, `401`, `404`, `405` |
| `POST` | `/api/partidas/avanzar.php` | Sesión + CSRF | `200`, `400`, `401`, `403`, `404`, `409`, `422` |
| `POST` | `/api/partidas/marcar.php` | Sesión + CSRF | `200`, `400`, `401`, `403`, `404`, `409`, `422` |

## Ejemplos de peticiones y respuestas

### 1. `GET /api/catalogo.php`

Devuelve la lista de canciones activas desde Supabase.

```json
{
  "ok": true,
  "data": [
    {
      "id": 1,
      "title": "Complicated",
      "artist": "Avril Lavigne",
      "audio_path": null,
      "theme_slug": "identidad",
      "emotion_slug": "enfado",
      "active": true
    }
  ]
}
```

### 2. `POST /api/disponibilidad.php`

Valida modo, emociones y temas sin crear partida.

Petición:
```json
{
  "modo": "mix",
  "emotion": "romanticismo",
  "second_emotion": "enfado",
  "themes": []
}
```

Respuesta `200`:
```json
{
  "ok": true,
  "data": {
    "available": true,
    "total": 9,
    "first_count": 5,
    "second_count": 4,
    "message": "Modo mix válido: 5 de Romanticismo y 4 de Enfado"
  }
}
```

Error `422` (emoción desconocida):
```json
{
  "ok": false,
  "error": {
    "code": "INVALID_EMOTION",
    "message": "Debes indicar una emoción válida"
  }
}
```

### 3. `POST /api/register.php` y `POST /api/login.php`

Petición (`register.php`):
```json
{
  "nombre": "Laura Demo",
  "email": "laura@demo.local",
  "password": "MiPassword123"
}
```

Respuesta `201` (o `200` en `login.php`):
```json
{
  "ok": true,
  "data": {
    "user": {
      "id": 1,
      "nombre": "Laura Demo",
      "email": "laura@demo.local"
    },
    "csrf_token": "a1b2c3..."
  }
}
```

### 4. `GET /api/session.php` y `POST /api/logout.php`

- `GET /api/session.php`: devuelve `{ "authenticated": true, "user": {...}, "csrf_token": "..." }` o `{ "authenticated": false, "user": null, "csrf_token": null }`.
- `POST /api/logout.php` (con cabecera `X-CSRF-Token`): destruye la sesión, elimina la cookie `BINGOSESSID` y devuelve `{ "ok": true, "data": { "logged_out": true } }`.

### 5. `POST /api/partidas/crear.php`

Petición (con sesión y `X-CSRF-Token`):
```json
{
  "modo": "mix",
  "emotion": "romanticismo",
  "second_emotion": "enfado",
  "themes": [],
  "request_id": "550e8400-e29b-41d4-a716-446655440000"
}
```

Respuesta `201` (o `200` si el `request_id` ya existía para el usuario): devuelve el objeto completo de la partida con `estado: "active"`, `ronda: 0`, `total_sorteo: 9..15`, `version: 1`, `linea: false`, `bingo: false` y `carton` de 9 casillas (`posicion` `0..8`).

### 6. `GET /api/partidas/listar.php` y `GET /api/partidas/leer.php?id=...`

- `listar.php`: devuelve el historial ordenado del usuario autenticado.
- `leer.php?id=1`: devuelve el detalle completo de la partida `1` si pertenece al usuario autenticado, o `404 GAME_NOT_FOUND` si no existe o pertenece a otro usuario.

### 7. `POST /api/partidas/avanzar.php`

Petición:
```json
{
  "id": 1,
  "version": 1
}
```

Incrementa `ronda` y `version` (`200`), o responde `409 VERSION_CONFLICT` si la `version` enviada no coincide con la guardada en MariaDB.

### 8. `POST /api/partidas/marcar.php`

Petición:
```json
{
  "id": 1,
  "version": 2,
  "posicion": 0
}
```

Marca la casilla si la canción ya ha salido en el sorteo y calcula `linea` (solo filas horizontales `0-1-2`, `3-4-5`, `6-7-8`) y `bingo` (las 9 casillas marcadas -> `estado: "completed"`). Rechaza con `422` si la canción no ha salido, ya estaba marcada o la partida finalizó, y con `409` si la `version` quedó desactualizada.
