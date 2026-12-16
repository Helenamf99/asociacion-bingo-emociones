import { obtenerEmocion, obtenerTema } from '../lib/emociones';

export default function Cancion({
  cancion,
  indice,
  enPartida = false,
  partidaFinalizada = false,
  ocupada = false,
  onMarcar,
}) {
  const emocion = obtenerEmocion(cancion.emotion_slug);
  const temaNombre = obtenerTema(cancion.theme_slug);
  const marcada = Boolean(cancion.marcada);
  const sorteada = Boolean(cancion.sorteada);

  let estadoTexto = 'Catálogo';
  let claseEstado = '';
  if (enPartida) {
    if (marcada) {
      estadoTexto = 'Marcada ✓';
      claseEstado = 'casilla-marcada';
    } else if (sorteada) {
      estadoTexto = '¡Ha salido! Pulsa para marcar';
      claseEstado = 'casilla-sorteada';
    } else {
      estadoTexto = 'Sin salir (pulsa para probar validación)';
      claseEstado = 'casilla-pendiente';
    }
  }

  const posVisible = cancion.posicion ?? indice;

  if (!enPartida) {
    return (
      <article
        className="casilla"
        style={{ borderTop: `4px solid ${emocion.color}` }}
      >
        <span className="casilla-pos">Casilla #{posVisible}</span>
        <h3>{cancion.title}</h3>
        <p className="casilla-artista">{cancion.artist}</p>
        <p className="casilla-meta">
          <span className="pill-emocion" style={{ backgroundColor: emocion.color }}>
            {emocion.nombre}
          </span>
          <span>{temaNombre}</span>
        </p>
      </article>
    );
  }

  return (
    <button
      type="button"
      className={`casilla casilla-boton ${claseEstado}`}
      style={{ borderTop: `4px solid ${emocion.color}` }}
      disabled={ocupada || marcada || partidaFinalizada}
      onClick={() => onMarcar?.(cancion.posicion)}
      aria-pressed={marcada}
      aria-label={`Casilla ${posVisible}: ${cancion.title} de ${cancion.artist}. Estado: ${estadoTexto}`}
    >
      <span className="casilla-pos">Casilla #{posVisible}</span>
      <strong className="casilla-titulo">{cancion.title}</strong>
      <span className="casilla-artista">{cancion.artist}</span>
      <span className="casilla-meta">
        <span className="pill-emocion" style={{ backgroundColor: emocion.color }}>
          {emocion.nombre}
        </span>
        <span>{temaNombre}</span>
      </span>
      <span className="casilla-estado">{estadoTexto}</span>
    </button>
  );
}
