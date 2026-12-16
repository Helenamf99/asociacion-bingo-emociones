# Evidencias de la práctica: Bingo musical por temas y emociones

## 1. Información general

- Proyecto: Bingo musical individual por temas y emociones.
- Tecnología backend: PHP 8.5, Apache, MariaDB 11.4 y Supabase.
- Tecnología frontend: React, Vite y JavaScript.
- Entorno local: Docker Compose en el puerto 8093 y Vite en el puerto 5174.
- Objetivo: demostrar que PHP aplica las reglas y conserva el estado, mientras React solo presenta y solicita confirmaciones al servidor.

El resultado entrega una aplicación completa con cuentas, filtros por emociones y temas, creación de partidas, sorteo, marcas, línea, bingo, audio sintético autorizado e historial persistente.

---

## 2. Preparación del entorno

### 2.1. Proyecto y control de versiones

Se creó la estructura de proyecto acumulativa con Git, Docker, backend PHP privado, frontend React y documentación.

La carpeta `backend/lib/` contiene reglas y credenciales internas. La carpeta `backend/public/` contiene únicamente la raíz web publicada por Apache.

El archivo `.gitignore` excluye:

- `.env`
- `frontend/node_modules/`
- `frontend/dist/`
- archivos `*.log`

Comprobación realizada:

```powershell
git status
```

El archivo `.env` no aparece como pendiente de subida.

### 2.2. Configuración de Docker

El proyecto utiliza:

- `web`: PHP 8.5 con Apache, `pdo_mysql` y `curl`.
- `mariadb`: base de datos `bingo` y usuario `bingo_app`.
- `maria_data`: volumen persistente de MariaDB.
- Puerto local `127.0.0.1:8093` para Apache/PHP.

Comandos utilizados:

```powershell
docker compose config --quiet
docker compose up -d --build
docker compose ps
docker compose exec web php -m
```

Evidencia:

- [Servicios Docker y extensiones PHP](capturas/15-docker-servicios.png)

---

## 3. Backend PHP y contrato HTTP

### 3.1. Página PHP/HTML

Se creó una vista tradicional en `backend/public/php/carton.php`. La página utiliza arrays PHP, `foreach` y `htmlspecialchars()` para mostrar el cartón 3 × 3 de forma segura.

Comprobación:

- El título que contenía HTML se mostraba como texto.
- La vista mostraba nueve canciones y los datos de emoción y tema.
- El enlace permitía volver a React.

Evidencia:

- [Cartón PHP/HTML](capturas/02-carton-php.png)

### 3.2. API JSON

Las rutas públicas y privadas siguen el contrato:

```json
{"ok":true,"data":{}}
```

o:

```json
{"ok":false,"error":{"code":"CODIGO","message":"Mensaje"}}
```

El catálogo se comprobó con:

```powershell
curl.exe -i http://localhost:8093/api/catalogo.php
curl.exe -i -X POST http://localhost:8093/api/catalogo.php
```

Resultados:

- `GET /api/catalogo.php`: `200`.
- `POST /api/catalogo.php`: `405`.
- El tipo de contenido era JSON.
- React recibía el mismo catálogo que la vista PHP.

Evidencias:

- [Respuesta JSON del catálogo](capturas/03-api-catalogo-json.png)
- [GET 200, POST 422 y método 405](capturas/14-post-disponibilidad-200-422-405.png)

---

## 4. Supabase y MariaDB

### 4.1. Supabase

Se creó la tabla `public.canciones` con título, artista, ruta de audio, tema, emoción y estado activo.

La seguridad RLS:

- desactiva el acceso anónimo por defecto;
- concede solo lectura al rol `anon`;
- publica únicamente filas con `active = true`.

PHP consulta Supabase mediante cURL con la clave publishable. React no conoce la URL ni la clave de Supabase.

Resultado de la comprobación:

- 31 canciones activas disponibles.
- una fila inactiva no aparece.

### 4.2. MariaDB

El esquema contiene:

- `usuarios`;
- `partidas`;
- `partida_canciones`.

Las restricciones evitan datos imposibles mediante claves únicas, claves foráneas, estados definidos y posiciones únicas.

Cada partida guarda una copia de los metadatos utilizados. De este modo, el historial sigue siendo válido aunque cambie el catálogo externo.

---

## 5. Interfaz React

Se creó React con Vite en el puerto 5174.

El archivo `vite.config.js` envía `/api` y `/audio` al servidor PHP del puerto 8093.

Los componentes principales son:

- `AuthPanel`: registro, login y logout.
- `SelectorEmocion`: modo, emociones y temas.
- `Carton`: presentación 3 × 3.
- `PartidaActiva`: sorteo, marcas y audio.
- `HistorialPartidas`: consulta y recuperación de partidas.

La petición HTTP se centraliza en `frontend/src/lib/api.js`. React siempre devuelve un estado de carga, resultado o error.

Evidencia:

- [React, catálogo y selector](capturas/01-react-catalogo.png)

---

## 6. Selección y disponibilidad

Se implementó `POST /api/disponibilidad.php`.

La comprobación de una combinación válida mostró:

- modo mix;
- 5 canciones de Romanticismo;
- 4 canciones de Enfado;
- total elegible de 9 canciones;
- resultado HTTP `200`.

Se comprobó también que:

- una emoción desconocida devuelve `422`;
- `POST` sobre la ruta GET de catálogo devuelve `405`;
- la ausencia o el tipo incorrecto de datos devuelve el error correspondiente.

Evidencias:

- [Disponibilidad mix válida](capturas/07-disponibilidad-mix-200.png)
- [Respuestas 200, 422 y 405](capturas/14-post-disponibilidad-200-422-405.png)

---

## 7. Cuentas y seguridad

### 7.1. Registro y login

El registro valida nombre, correo y contraseña. La contraseña se guarda con `password_hash()` y se verifica con `password_verify()`.

Comprobaciones realizadas:

- correo o contraseña incorrectos: `401`;
- registro válido: `201`;
- registro duplicado: `422`;
- sesión iniciada: `200`;
- sesión cerrada: `200`;
- ruta privada después de logout: `401`.

La sesión usa la cookie `BINGOSESSID` con `HttpOnly` y `SameSite=Lax`.

Evidencias:

- [Error de login con 401](capturas/04-login-error-401.png)
- [Formulario de registro](capturas/05-formulario-registro.png)
- [Sesión activa](capturas/06-sesion-activa.png)
- [Sesión cerrada](capturas/12-sesion-cerrada.png)
- [Ruta privada sin sesión con 401](capturas/13-ruta-privada-401.png)

### 7.2. CSRF

Los `POST` con efecto llevan `X-CSRF-Token`.

Comprobaciones:

- logout sin token correcto: `403`;
- logout con token correcto: `200`;
- creación sin CSRF: `403`.

La interfaz nunca decide si el token es válido: PHP lo valida.

---

## 8. Creación y flujo de una partida

Al crear una partida, PHP:

1. valida la sesión;
2. valida CSRF;
3. obtiene el catálogo;
4. aplica las reglas de disponibilidad;
5. construye el cartón 3 × 3;
6. crea el sorteo de 9 a 15 canciones;
7. guarda partida y canciones en una transacción;
8. devuelve la partida confirmada con versión inicial 1.

El campo `request_id` evita duplicados ante doble clic o reintento.

Comprobaciones:

- primera creación válida: `201`;
- reintento con el mismo `request_id`: `200` y misma partida;
- combinación insuficiente: `422`;
- partida creada sin sesión: `401`;
- creación sin CSRF: `403`.

Evidencias:

- [Disponibilidad válida antes de crear](capturas/07-disponibilidad-mix-200.png)
- [Partida creada con ronda 0 y versión 1](capturas/08-partida-creada.png)

---

## 9. Sorteo, marcas y premios

### 9.1. Reglas verificadas

Las reglas se separaron en funciones PHP puras:

- filtrar canciones;
- evaluar disponibilidad;
- construir cartón y sorteo;
- validar una marca;
- detectar línea;
- detectar bingo.

Comprobaciones unitarias:

- solo 8 canciones elegibles: se rechaza;
- mix con 4 + 10: se rechaza por faltar la primera emoción;
- mix válido 5 + 4: cartón válido y sorteo sin duplicados;
- temas OR y emoción AND;
- marcar en ronda 0: se rechaza;
- marcas `0, 1, 2`: línea;
- marcas `0, 4, 8`: no línea;
- nueve marcas válidas: bingo y estado `completed`.

Evidencia:

- [Pruebas puras de reglas](capturas/16-pruebas-reglas-php.png)

### 9.2. Marca prematura

React permitió pulsar una casilla antes del sorteo, pero PHP rechazó la acción con `422`.

La respuesta mostrada en React fue:

> Esa canción todavía no ha salido en el sorteo

Evidencia:

- [Marca prematura rechazada con 422](capturas/09-marca-prematura-422.png)

### 9.3. Avance del sorteo

Al pulsar «Avanzar sorteo», PHP incrementó:

- `ronda` de 0 a 1;
- `version` de 1 a 2.

React mostró solo la canción confirmada por el servidor y habilitó la casilla que contenía esa canción.

Evidencia:

- [Primera ronda de sorteo](capturas/10-sorteo-ronda-1.png)

### 9.4. Marca válida

Al marcar una canción que ya había salido:

- PHP guardó la marca;
- incrementó la versión;
- incrementó el contador a 1 de 9;
- React mostró la casilla como marcada.

Evidencia:

- [Marca válida guardada](capturas/11-marca-valida.png)

### 9.5. Conflicto de versión

La prueba E2E envió una versión antigua `999` al avanzar una partida.

PHP respondió `409 VERSION_CONFLICT`.

Ante ese conflicto, React vuelve a consultar la partida mediante `leer.php`.

### 9.6. Línea y bingo

La prueba E2E completó el sorteo y marcó las nueve posiciones:

- al marcar `0, 1, 2`, PHP activó línea;
- al marcar las nueve casillas, PHP activó bingo;
- el estado pasó a `completed`;
- una acción posterior fue rechazada con `422`.

Las pruebas también comprobaron que la diagonal no se considera línea.

---

## 10. Historial e aislamiento

El historial pertenece al usuario autenticado.

Comprobaciones:

- el propietario obtiene `200` y puede leer su partida;
- otro usuario obtiene `404` al leer la partida ajena;
- otro usuario obtiene `404` al intentar avanzar;
- otro usuario obtiene `404` al intentar marcar.

El `404` se utiliza también para una partida inexistente o ajena. Así no se revela si existe una partida que pertenece a otra persona.

La captura de ruta privada mostró:

```json
{"ok":false,"error":{"code":"UNAUTHORIZED","message":"Debes iniciar sesión para realizar esta acción"}}
```

Evidencia:

- [Logout y bloqueo de ruta privada](capturas/13-ruta-privada-401.png)

---

## 11. Pruebas HTTP E2E

Se ejecutó el cliente E2E contra Apache/PHP:

```powershell
docker compose exec web php /var/www/tests/api_e2e_test.php http://127.0.0.1:80
```

Se comprobaron ocho bloques:

1. catálogo y método no permitido;
2. disponibilidad y validación JSON;
3. rutas privadas sin sesión;
4. registro, sesión y logout con CSRF;
5. login correcto e incorrecto;
6. creación, idempotencia y CSRF;
7. sorteo, marcas, línea, bingo y `409`;
8. historial y aislamiento entre usuarios.

Resultado:

- 8 comprobaciones;
- 0 fallos.

Evidencia:

- [Resumen de pruebas HTTP E2E](capturas/17-pruebas-api-e2e.png)

---

## 12. Pruebas de React y PHP

Comandos utilizados:

```powershell
docker compose exec web php /var/www/tests/juego_test.php
docker compose exec web php /var/www/tests/api_e2e_test.php http://127.0.0.1:80
Set-Location frontend
npm run build
```

Resultados:

- pruebas PHP puras: 8 pruebas, 0 fallos;
- API E2E: 8 comprobaciones, 0 fallos;
- build React/Vite: correcto.

Evidencias:

- [Pruebas PHP puras](capturas/16-pruebas-reglas-php.png)
- [Pruebas API E2E](capturas/17-pruebas-api-e2e.png)
- [Build React/Vite](capturas/18-react-build.png)

---

## 13. Audio y accesibilidad

La versión actual usa una muestra sintética autorizada sin depender de archivos MP3 externos.

Se implementaron:

- reproducción;
- pausa;
- detención;
- color visible por emoción;
- nombre textual de la emoción;
- nombre textual de marcada/sin salir;
- botones accesibles y navegación por teclado.

Cuando se activa la reproducción, solo puede usar el estado confirmado por PHP y la canción de la ronda guardada.

---

## 14. Índice de capturas

| N.º | Captura | Comprobación |
| --- | --- | --- |
| 01 | [React y catálogo](capturas/01-react-catalogo.png) | Carga React y muestra 31 canciones |
| 02 | [Cartón PHP](capturas/02-carton-php.png) | Vista PHP/HTML 3 × 3 |
| 03 | [JSON catálogo](capturas/03-api-catalogo-json.png) | GET exitoso con contrato JSON |
| 04 | [Login 401](capturas/04-login-error-401.png) | Credenciales incorrectas |
| 05 | [Registro](capturas/05-formulario-registro.png) | Formulario de alta |
| 06 | [Sesión activa](capturas/06-sesion-activa.png) | Usuario autenticado |
| 07 | [Disponibilidad mix](capturas/07-disponibilidad-mix-200.png) | Mix 5 + 4 válido |
| 08 | [Partida creada](capturas/08-partida-creada.png) | Ronda 0, versión 1 e historial |
| 09 | [Marca prematura](capturas/09-marca-prematura-422.png) | PHP rechaza marca antes del sorteo |
| 10 | [Ronda 1](capturas/10-sorteo-ronda-1.png) | Primera canción sorteada |
| 11 | [Marca válida](capturas/11-marca-valida.png) | Marca confirmada por PHP |
| 12 | [Logout](capturas/12-sesion-cerrada.png) | Sesión eliminada |
| 13 | [Ruta privada 401](capturas/13-ruta-privada-401.png) | Bloqueo sin autenticación |
| 14 | [POST 200/422/405](capturas/14-post-disponibilidad-200-422-405.png) | Contrato HTTP y validación |
| 15 | [Docker](capturas/15-docker-servicios.png) | Contenedores y extensiones |
| 16 | [Reglas PHP](capturas/16-pruebas-reglas-php.png) | 8 pruebas puras |
| 17 | [API E2E](capturas/17-pruebas-api-e2e.png) | 8 comprobaciones HTTP |
| 18 | [Build React](capturas/18-react-build.png) | Compilación correcta |

---

## 15. Conclusión

Las evidencias demuestran el reparto de responsabilidades requerido:

- React dibuja la interfaz y presenta estados.
- PHP valida sesiones, CSRF, disponibilidad, sorteo, marcas y premios.
- MariaDB conserva usuarios, partidas e historial.
- Supabase proporciona el catálogo activo de solo lectura.
- El navegador no puede cambiar las reglas ni acceder directamente a MariaDB.

Los resultados HTTP y las pruebas unitarias confirman que el servidor rechaza datos inválidos, marcas prematuras, versiones antiguas y accesos a partidas ajenas.
