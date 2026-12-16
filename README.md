# Bingo musical por temas y emociones

Aplicación web de bingo musical personalizable desarrollada con **PHP 8.5 + Apache**, **MariaDB 11.4**, **Supabase (catálogo de solo lectura con RLS)**, **React + Vite** y **Docker Compose**.

## Requisitos previos

- Docker Desktop (con Docker Compose v2)
- Node.js 20.19+ (recomendado 22 LTS) y npm
- Proyecto Supabase con la tabla `public.canciones` y política RLS de solo lectura para `active = true`

## Estructura del proyecto

```text
asociacion-bingo-emociones/
├── compose.yaml               # Servicios web (Apache/PHP) y mariadb
├── .env.example               # Plantilla de variables de entorno
├── .gitignore                 # Excluye .env, node_modules, dist y logs
├── docker/Dockerfile          # PHP 8.5 Apache + pdo_mysql + curl
├── backend/
│   ├── lib/                   # Lógica privada (fuera de DocumentRoot)
│   ├── public/                # Raíz pública Apache (index.php, api/, php/)
│   └── tests/                 # Pruebas unitarias y E2E de la API
├── sql/mariadb/01-esquema.sql # Esquema relacional de usuarios y partidas
├── frontend/                  # Aplicación React + Vite (puerto 5174)
└── docs/                      # Arquitectura, contrato API y pruebas
```

## Instalación y arranque en limpio

### 1. Configurar variables de entorno

Copia `.env.example` a `.env` en la raíz del proyecto y rellena tus credenciales (`.env` está excluido de Git):

```powershell
Copy-Item .env.example .env
```

Variables necesarias en `.env`:

- `DB_PASSWORD`: contraseña del usuario `bingo_app` en MariaDB.
- `DB_ROOT_PASSWORD`: contraseña de `root` en MariaDB.
- `SUPABASE_URL`: URL HTTPS de tu proyecto Supabase.
- `SUPABASE_PUBLISHABLE_KEY`: clave pública (`publishable` / `anon`) de Supabase.

### 2. Levantar PHP y MariaDB con Docker

Desde la raíz del proyecto:

```powershell
docker compose up -d --build
docker compose ps
docker compose exec web php -m
```

- Al arrancar por primera vez con el volumen vacío, MariaDB ejecuta automáticamente `sql/mariadb/01-esquema.sql`.
- Si necesitas importar el esquema manualmente sobre una base existente:

```powershell
Get-Content sql\mariadb\01-esquema.sql | docker compose exec -T mariadb mariadb -u bingo_app -p"<DB_PASSWORD>" bingo
```

### 3. Instalar y arrancar el frontend React

En otra terminal, desde `frontend/`:

```powershell
cd frontend
npm install
npm run dev -- --port 5174
```

Para generar la versión de producción (no se sube a Git):

```powershell
npm run build
```

## URLs del proyecto

- **Interfaz React (Vite)**: `http://localhost:5174` (proxy automático de `/api` y `/audio` hacia `:8093`)
- **Vista PHP/HTML compartida**: `http://localhost:8093/php/carton.php`
- **Índice servidor PHP**: `http://localhost:8093/`
- **Catálogo JSON**: `http://localhost:8093/api/catalogo.php`

## Pruebas automatizadas

Desde la raíz del proyecto, con Docker en marcha:

```powershell
# Pruebas unitarias puras de reglas del juego (sin React ni SQL)
docker compose exec web php /var/www/tests/juego_test.php

# Pruebas HTTP E2E de las 11 rutas de la API, sesiones, CSRF, 409 y aislamiento
docker compose exec web php /var/www/tests/api_e2e_test.php http://127.0.0.1:80
```

## Documentación de entrega

- [Memoria de evidencias y comprobaciones](docs/evidencias-practica.md)
- [Resumen de pruebas y capturas](docs/pruebas.md)
