<?php

require_once '/var/www/lib/canciones_prueba.php';

function escapar($texto) {
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Cartón de bingo musical</title>
</head>
<body>

    <h1>Cartón de bingo musical</h1>

    <div class="carton">
        <?php foreach ($canciones as $cancion): ?>
            <div class="casilla">
                <h3><?= escapar($cancion['title']) ?></h3>
                <p><?= escapar($cancion['artist']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>

</body>
</html>
<style>
    .carton {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 10px;
    }

    .casilla {
        border: 1px solid black;
        padding: 15px;
    }
</style>