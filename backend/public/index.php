<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bingo musical · Servidor PHP</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; max-width: 720px; margin: 2rem auto; padding: 0 1rem; color: #0f172a; background: #f8fafc; line-height: 1.5; }
        .card { background: #fff; border: 1px solid #cbd5e1; border-radius: 12px; padding: 1.5rem; }
        a { color: #0369a1; font-weight: 600; }
        code { background: #e2e8f0; padding: 0.15rem 0.4rem; border-radius: 4px; }
    </style>
</head>
<body>
    <main class="card">
        <h1>Bingo musical - Servidor PHP funcionando</h1>
        <p>Versión de PHP: <code><?= htmlspecialchars(PHP_VERSION, ENT_QUOTES, 'UTF-8') ?></code></p>
        <ul>
            <li><a href="/php/carton.php">Abrir vista PHP/HTML del Bingo (cartón 3 × 3, cuentas y partidas)</a></li>
            <li><a href="/api/catalogo.php">Consultar catálogo JSON (GET /api/catalogo.php)</a></li>
            <li>Interfaz React (Vite): <code>http://localhost:5174</code></li>
        </ul>
    </main>
</body>
</html>
