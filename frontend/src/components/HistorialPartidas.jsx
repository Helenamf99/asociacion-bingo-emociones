import { obtenerEmocion } from '../lib/emociones';

export default function HistorialPartidas({ partidas, activaId, cargando, onSeleccionar, onRecargar }) {
  return (
    <section className="tarjeta" aria-label="Historial de partidas">
      <div className="cabecera-seccion">
        <h2>Historial de partidas</h2>
        <button type="button" className="btn btn-secundario" onClick={onRecargar} disabled={cargando}>
          {cargando ? 'Actualizando...' : 'Actualizar historial'}
        </button>
      </div>

      {partidas.length === 0 ? (
        <p className="texto-suave">Todavía no has creado ninguna partida.</p>
      ) : (
        <ul className="historial-lista">
          {partidas.map((p) => {
            const e1 = obtenerEmocion(p.emotion_slug);
            const e2 = p.second_emotion_slug ? obtenerEmocion(p.second_emotion_slug) : null;
            const esActiva = p.id === activaId;
            return (
              <li key={p.id} className={`historial-item ${esActiva ? 'historial-activa' : ''}`}>
                <div>
                  <strong>Partida #{p.id}</strong> · {p.modo === 'mixto' ? 'Mix' : 'Simple'} ·{' '}
                  <span className="pill-emocion" style={{ backgroundColor: e1.color }}>
                    {e1.nombre}
                  </span>
                  {e2 && (
                    <>
                      {' + '}
                      <span className="pill-emocion" style={{ backgroundColor: e2.color }}>
                        {e2.nombre}
                      </span>
                    </>
                  )}
                  <p className="texto-suave">
                    Ronda {p.ronda}/{p.total_sorteo} · Marcadas: {p.marcadas}/9 ·{' '}
                    {p.bingo ? 'Bingo ✓ (Finalizada)' : p.linea ? 'Línea ✓ (En curso)' : 'En curso'}
                  </p>
                </div>

                <button
                  type="button"
                  className="btn btn-secundario"
                  onClick={() => onSeleccionar(p.id)}
                >
                  {esActiva ? 'Abierta' : 'Recuperar'}
                </button>
              </li>
            );
          })}
        </ul>
      )}
    </section>
  );
}
