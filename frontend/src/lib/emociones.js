// Solo presentación y apoyo visual: quien decide qué es válido es PHP.
export const EMOCIONES = [
  { slug: 'alegria', nombre: 'Alegría', color: '#B45309' },
  { slug: 'calma', nombre: 'Calma', color: '#0F766E' },
  { slug: 'energia', nombre: 'Energía', color: '#C2410C' },
  { slug: 'enfado', nombre: 'Enfado', color: '#B91C1C' },
  { slug: 'esperanza', nombre: 'Esperanza', color: '#15803D' },
  { slug: 'euforia', nombre: 'Euforia', color: '#A21CAF' },
  { slug: 'melancolia', nombre: 'Melancolía', color: '#4338CA' },
  { slug: 'nostalgia', nombre: 'Nostalgia', color: '#92400E' },
  { slug: 'romanticismo', nombre: 'Romanticismo', color: '#BE185D' },
  { slug: 'sorpresa', nombre: 'Sorpresa', color: '#0369A1' },
  { slug: 'ternura', nombre: 'Ternura', color: '#7E22CE' },
  { slug: 'tristeza', nombre: 'Tristeza', color: '#1D4ED8' },
];

export const TEMAS = [
  { slug: 'amor', nombre: 'Amor' },
  { slug: 'desamor', nombre: 'Desamor' },
  { slug: 'deseo', nombre: 'Deseo' },
  { slug: 'superacion', nombre: 'Superación' },
  { slug: 'identidad', nombre: 'Identidad' },
  { slug: 'juventud', nombre: 'Juventud' },
  { slug: 'reflexion', nombre: 'Reflexión' },
  { slug: 'amistad', nombre: 'Amistad' },
];

export function obtenerEmocion(slug) {
  return EMOCIONES.find((e) => e.slug === slug) ?? {
    slug,
    nombre: slug || 'Desconocida',
    color: '#334155',
  };
}

export function obtenerTema(slug) {
  return TEMAS.find((t) => t.slug === slug)?.nombre ?? slug;
}
