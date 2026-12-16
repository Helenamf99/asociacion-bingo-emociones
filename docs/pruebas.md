# Pruebas realizadas y resultados

## 1. Pruebas unitarias de reglas del juego (`backend/tests/juego_test.php`)

Ejecutadas sin React ni SQL con `docker compose exec web php /var/www/tests/juego_test.php`:

| Caso probado | Resultado | Detalle observado |
| --- | --- | --- |
| Solo 8 canciones elegibles | PASS | `evaluar_disponibilidad` devuelve `available=false` y `construir_partida_canciones` lanza `DomainException`. |
| Mix: 4 calma + 10 energía | PASS | Rechazado: `"Faltan canciones de Calma (4 disponibles, se necesitan 5)"`. |
| Mix válido: 5 + 4 | PASS | Cartón exacto de 9 casillas (`5 + 4`), sorteo de `9..15` canciones sin duplicados. |
| Filtro por temas (OR temas, AND emoción) | PASS | `amor` OR `superacion` con emoción `esperanza` selecciona exactamente las 9 canciones elegibles. |
| Marcar antes del sorteo (`ronda = 0`) | PASS | Rechazado: `"Esa canción todavía no ha salido en el sorteo"`. |
| Marcas `0, 1 y 2` | PASS | `detectar_linea` devuelve `true` (línea horizontal) y `detectar_bingo` `false`. |
| Marcas `0, 4 y 8` (diagonal) | PASS | `detectar_linea` devuelve `false` (las diagonales no cuentan). |
| 9 casillas válidas marcadas + intento posterior | PASS | `bingo=true`, `estado='completed'` y cualquier marca posterior se rechaza. |

**Resultado**: `8 pruebas, 0 fallos`.

## 2. Pruebas E2E HTTP sobre la API (`backend/tests/api_e2e_test.php`)

Ejecutadas contra Apache/PHP (`http://127.0.0.1:80`) con `docker compose exec web php /var/www/tests/api_e2e_test.php http://127.0.0.1:80`:

| Comprobación | Resultado | Detalle observado |
| --- | --- | --- |
| `GET /api/catalogo.php` y método prohibido | PASS | `200 OK` con 31 canciones activas de Supabase; `POST` responde `405`. |
| `POST /api/disponibilidad.php` | PASS | Mix `romanticismo + enfado` -> `200 available=true (9)`; `simple + calma` -> `200 available=false (1)`; emoción desconocida (`feliz`) -> `422`; JSON inválido -> `400`. |
| Protección de rutas privadas sin sesión | PASS | `listar.php`, `leer.php`, `crear.php`, `avanzar.php` y `marcar.php` devuelven `401`. |
| Registro, duplicados, sesión y logout con CSRF | PASS | `register.php` -> `201`; email repetido -> `422`; `session.php` -> `200`; `logout.php` sin CSRF -> `403`; `logout.php` válido -> `200`; ruta privada post-logout -> `401`. |
| Login inválido y válido | PASS | Clave incorrecta -> `401`; credenciales válidas -> `200` con cookie `BINGOSESSID` y `csrf_token`. |
| Creación de partida e idempotencia (`request_id`) | PASS | Sin CSRF -> `403`; regla insuficiente (`simple + calma`) -> `422`; creación válida -> `201` (`ronda=0, version=1`); mismo `request_id` -> `200` devolviendo la misma partida sin duplicar. |
| Marcas, conflicto `409`, línea y bingo completo | PASS | Marca antes de sorteo -> `422`; versión antigua en `avanzar.php` -> `409`; marca repetida -> `422`; línea en `0-1-2`; bingo al marcar las 9 (`estado=completed`); acción tras bingo -> `422`. |
| Historial y aislamiento entre usuarios | PASS | Usuario A recupera su historial (`200`); Usuario B recibe `404` en `leer.php`, `avanzar.php` y `marcar.php` sobre la partida de Usuario A. |

**Resultado**: `8 comprobaciones, 0 fallos`.

## 3. Comprobaciones de calidad de código y arranque HTTP

- **Lint PHP (`php -l`)**: 24/24 archivos PHP en `backend/lib`, `backend/public` y `backend/tests` sin errores de sintaxis.
- **Lint y build React (`npm run lint` y `npm run build`)**: 0 errores ESLint y compilación Vite limpia.
- **Disponibilidad HTTP**:
  - `http://localhost:5174/` -> `200`
  - `http://localhost:5174/api/catalogo.php` (proxy Vite) -> `200`
  - `http://localhost:8093/` -> `200`
  - `http://localhost:8093/php/carton.php` -> `200`

## 4. Verificación en navegador y capturas

Capturas realizadas con la aplicación y el servidor en marcha.

| Evidencia | Qué demuestra |
| --- | --- |
| [React y selector de emociones](capturas/01-react-catalogo.png) | React carga el catálogo desde PHP, muestra el cartón de ejemplo y deshabilita emociones que no cumplen el mínimo de canciones. |
| [Cartón PHP/HTML](capturas/02-carton-php.png) | La vista tradicional publica el cartón 3 × 3 con el mismo catálogo y la misma presentación por emociones y temas. |
| [Respuesta JSON del catálogo](capturas/03-api-catalogo-json.png) | `GET /api/catalogo.php` responde `200` con el contrato `{ok:true,data:[...]}` y 31 canciones activas. |
| [Error de login](capturas/04-login-error-401.png) | Credenciales incorrectas devuelven `401` y el mensaje visible en React. |
| [Formulario de registro](capturas/05-formulario-registro.png) | El formulario permite crear una cuenta con datos controlados. |
| [Sesión activa](capturas/06-sesion-activa.png) | Tras registrar o entrar, React recibe el usuario y el token CSRF. |
| [Disponibilidad 200](capturas/07-disponibilidad-mix-200.png) | Mix válido con 5 Romanticismo y 4 Enfado. |
| [Partida creada](capturas/08-partida-creada.png) | Cartón real creado por PHP con ronda 0 y versión 1. |
| [Marca prematura 422](capturas/09-marca-prematura-422.png) | PHP impide marcar antes de que la canción salga. |
| [Sorteo ronda 1](capturas/10-sorteo-ronda-1.png) | PHP confirma ronda 1 y React habilita la casilla sorteada. |
| [Marca válida](capturas/11-marca-valida.png) | PHP confirma una marca y aumenta versión y marcadas. |
| [Logout](capturas/12-sesion-cerrada.png) | Cierre de sesión visible y botones privados deshabilitados. |
| [Ruta privada 401](capturas/13-ruta-privada-401.png) | `listar.php` rechaza una petición sin sesión. |
| [POST 200/422/405](capturas/14-post-disponibilidad-200-422-405.png) | Respuestas HTTP reales de disponibilidad y método. |
| [Docker](capturas/15-docker-servicios.png) | MariaDB y Apache/PHP en marcha, con `curl` y `pdo_mysql`. |
| [Reglas PHP](capturas/16-pruebas-reglas-php.png) | Las ocho pruebas puras pasan sin React ni SQL. |
| [API E2E](capturas/17-pruebas-api-e2e.png) | Las ocho comprobaciones HTTP pasan. |
| [Build React](capturas/18-react-build.png) | Vite genera la versión compilada sin errores. |

## 5. Orden real de comprobación

1. Arrancar Docker: `docker compose up -d --build`.
2. Abrir `http://localhost:8093/php/carton.php`.
3. Abrir `http://localhost:5174`.
4. Comprobar `GET /api/catalogo.php` en el navegador o en DevTools → Network.
5. Ejecutar las pruebas unitarias y E2E descritas en las secciones 1 y 2.
