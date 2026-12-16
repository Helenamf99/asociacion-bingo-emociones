# Arquitectura del proyecto

## Visión general

La aplicación separa presentación, reglas de negocio y persistencia en cuatro piezas:

```text
Navegador (React + Vite :5174) ──fetch /api (proxy Vite)──▶ Apache + PHP 8.5 (:8093)
Navegador (Vista PHP/HTML :8093/php/carton.php) ───────────▶ Apache + PHP 8.5 (:8093)
                                                                  │
                                          ┌───────────────────────┴───────────────────────┐
                                          ▼                                               ▼
                               Supabase (HTTPS + RLS)                             MariaDB 11.4 (PDO)
                          Catálogo de canciones activas                    usuarios, partidas, partida_canciones
```

- **Regla fundamental**: React nunca se conecta a MariaDB ni conoce la URL o clave de Supabase. Toda decisión de disponibilidad, creación de cartón, orden del sorteo, validación de marcas, línea y bingo se ejecuta y confirma exclusivamente en PHP.
- **Mismas reglas en ambas interfaces**: tanto los endpoints JSON (`/api/*`) como la vista tradicional (`/php/carton.php`) cargan `backend/lib/bootstrap.php` y reutilizan `juego.php` y `partidas_repo.php`, compartiendo la misma cookie de sesión (`BINGOSESSID`) y base de datos.

## Separación `public/` vs `lib/`

- `backend/public/`: único directorio publicado por Apache (`/var/www/html`). Contiene `index.php`, `php/carton.php` y los 11 endpoints en `api/`.
- `backend/lib/`: montado en `/var/www/lib:ro`, fuera de la raíz web. Contiene:
  - `http.php`: contrato JSON (`{ok:true,data:...}` / `{ok:false,error:{code,message}}`), `ErrorApi`, `exigir_metodo()`, `leer_json()` y `ejecutar_api()`.
  - `db.php`: conexión PDO singleton con `ATTR_EMULATE_PREPARES => false` y manejo controlado de fallos (`503 DB_UNAVAILABLE`).
  - `emociones.php`: lista oficial de las 12 emociones (con colores accesibles) y los temas musicales.
  - `catalogo.php`: consulta HTTPS por cURL a Supabase (`/rest/v1/canciones?active=eq.true`) y normalización defensiva de filas.
  - `auth.php`: sesiones seguras (`HttpOnly`, `SameSite=Lax`, `session_regenerate_id`), verificación de usuario y protección CSRF (`X-CSRF-Token` con `hash_equals`).
  - `juego.php`: funciones puras de filtrado, disponibilidad (simple `>= 9` y mix `5 + 4`), generación de cartón `3 × 3` y sorteo de `9..15` canciones sin duplicados, validación de marcas y detección de línea horizontal y bingo.
  - `partidas_repo.php`: repositorio transaccional en MariaDB (`beginTransaction`/`commit`/`rollBack`), idempotencia por `request_id` y control de concurrencia optimista mediante `version`.

## Esquema de base de datos (MariaDB)

Definido en [01-esquema.sql](../sql/mariadb/01-esquema.sql):

1. **`usuarios`**:
   - `id` (PK), `nombre`, `email` (`UNIQUE`), `password_hash` (`password_hash()`), `created_at`.
2. **`partidas`**:
   - `id` (PK), `usuario_id` (FK -> `usuarios.id` `ON DELETE CASCADE`), `modo` (`ENUM('simple','mixto')`), `emotion_slug`, `second_emotion_slug`, `themes` (JSON), `estado` (`ENUM('active','completed')`), `ronda`, `total_sorteo` (`CHECK BETWEEN 9 AND 15`), `linea`, `version`, `request_id` (`UNIQUE (usuario_id, request_id)`), `created_at`, `updated_at`.
3. **`partida_canciones`**:
   - Copia instantánea de metadatos del catálogo usada en la partida (`cancion_id`, `titulo`, `artista`, `audio_path`, `theme_slug`, `emotion_slug`).
   - `posicion` (`0..8` o `NULL` si solo forma parte del sorteo extra), `posicion_sorteo` (`1..15`), `sorteada`, `marcada`.
   - Restricciones `UNIQUE (partida_id, posicion)`, `UNIQUE (partida_id, posicion_sorteo)` y `UNIQUE (partida_id, cancion_id)`.

## Seguridad e integridad

- **Contraseñas**: `password_hash()` y `password_verify()`, con respuesta genérica `401` tanto si falla el correo como la contraseña.
- **Sesión y CSRF**: cookie `BINGOSESSID` con `HttpOnly` y `SameSite=Lax`; todas las rutas mutadoras privadas validan `X-CSRF-Token` (`403` si falla).
- **Aislamiento de cuentas**: toda lectura o mutación de partidas filtra por `usuario_id` de la sesión; una partida ajena devuelve `404` igual que una inexistente.
- **Concurrencia (`409 Conflict`)**: `avanzar.php` y `marcar.php` exigen la `version` conocida por el cliente (`WHERE id = ? AND usuario_id = ? AND version = ?`). Si otra pestaña avanzó antes, PHP responde `409` y React recarga la partida con `leer.php`.
- **Idempotencia**: `crear.php` usa `(usuario_id, request_id)` único para evitar partidas duplicadas ante reintentos o doble clic.
