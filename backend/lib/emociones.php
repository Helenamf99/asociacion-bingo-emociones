<?php
declare(strict_types=1);

/**
 * Catálogo permitido de las 12 emociones y los temas musicales.
 * slug => [nombre visible, color accesible]
 */
const EMOCIONES = [
    'alegria'      => ['Alegría',      '#B45309'],
    'calma'        => ['Calma',        '#0F766E'],
    'energia'      => ['Energía',      '#C2410C'],
    'enfado'       => ['Enfado',       '#B91C1C'],
    'esperanza'    => ['Esperanza',    '#15803D'],
    'euforia'      => ['Euforia',      '#A21CAF'],
    'melancolia'   => ['Melancolía',   '#4338CA'],
    'nostalgia'    => ['Nostalgia',    '#92400E'],
    'romanticismo' => ['Romanticismo', '#BE185D'],
    'sorpresa'     => ['Sorpresa',     '#0369A1'],
    'ternura'      => ['Ternura',      '#7E22CE'],
    'tristeza'     => ['Tristeza',     '#1D4ED8'],
];

const TEMAS = [
    'amor'       => 'Amor',
    'desamor'    => 'Desamor',
    'deseo'      => 'Deseo',
    'superacion' => 'Superación',
    'identidad'  => 'Identidad',
    'juventud'   => 'Juventud',
    'reflexion'  => 'Reflexión',
    'amistad'    => 'Amistad',
];

function es_emocion_valida(mixed $valor): bool
{
    return is_string($valor) && array_key_exists($valor, EMOCIONES);
}

function es_tema_valido(mixed $valor, array $temasExtra = []): bool
{
    if (!is_string($valor) || $valor === '') {
        return false;
    }

    return array_key_exists($valor, TEMAS) || in_array($valor, $temasExtra, true);
}

function nombre_emocion(string $slug): string
{
    return EMOCIONES[$slug][0] ?? ucfirst($slug);
}

function color_emocion(string $slug): string
{
    return EMOCIONES[$slug][1] ?? '#334155';
}
