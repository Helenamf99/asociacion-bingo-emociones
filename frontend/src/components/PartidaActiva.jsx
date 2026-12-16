import { useState } from 'react';
import { avanzarSorteo, leerPartida, marcarCasilla } from '../lib/api';
import { obtenerEmocion, obtenerTema } from '../lib/emociones';
import Carton from './Carton';
import ReproductorAudio from './ReproductorAudio';

export default function PartidaActiva({ partida, csrf, onPartidaActualizada }) {
  const [ocupada, setOcupada] = useState(false);
  const [error, setError] = useState('');
  const [aviso, setAviso] = useState('');

  if (!partida) {
    return null;
  }

  const emo1 = obtenerEmocion(partida.emotion_slug);
  const emo2 = partida.second_emotion_slug ? obtenerEmocion(partida.second_emotion_slug) : null;
  const finalizada = partida.estado !== 'active';

  async function manejarErrorConRecarga(e) {
    if (e.status === 409) {
      setAviso('Conflicto de versión (409): la partida cambió en otra pestaña. Recargando desde PHP...');
      try {
        const fresca = await leerPartida(partida.id);
        onPartidaActualizada?.(fresca);
      } catch (errRecarga) {
        setError(errRecarga.message);
      }
      return;
    }
    setError(e.message);
  }

  async function manejarAvanzar() {
    setOcupada(true);
    setError('');
    setAviso('');
    try {
      const actualizada = await avanzarSorteo(partida.id, partida.version, csrf);
      onPartidaActualizada?.(actualizada);
    } catch (e) {
      await manejarErrorConRecarga(e);
    } finally {
      setOcupada(false);
    }
  }

  async function manejarMarcar(posicion) {
    setOcupada(true);
    setError('');
    setAviso('');
    try {
      const actualizada = await marcarCasilla(partida.id, partida.version, posicion, csrf);
      onPartidaActualizada?.(actualizada);
    } catch (e) {
      await manejarErrorConRecarga(e);
    } finally {
      setOcupada(false);
    }
  }

  const estiloCabecera = emo2
    ? { background: `linear-gradient(135deg, ${emo1.color}, ${emo2.color})` }
    : { background: emo1.color };

  return (
    <section className="tarjeta partida-contenedor" aria-label={`Partida número ${partida.id}`}>
      <div className="partida-banner" style={estiloCabecera}>
        <div>
          <h2>
            Partida #{partida.id} · Modo {partida.modo === 'mixto' ? 'Mix (5 + 4)' : 'Simple'}
          </h2>
          <p className="partida-resumen">
            Emociones: <strong>{emo1.nombre}</strong>
            {emo2 ? ` + ${emo2.nombre}` : ''}
            {partida.themes?.length > 0
              ? ` · Temas: ${partida.themes.map(obtenerTema).join(', ')}`
              : ' · Todos los temas'}
          </p>
        </div>

        <div className="partida-meta-derecha">
          <span className="pill-clara">
            Ronda {partida.ronda} / {partida.total_sorteo}
          </span>
          <span className="pill-clara">
            Marcadas: {partida.marcadas} / 9
          </span>
          <span className="pill-clara">
            Versión: {partida.version}
          </span>
        </div>
      </div>

      {partida.linea && !partida.bingo && (
        <p className="aviso aviso-premio" role="status">
          ¡Línea horizontal completada! Sigue jugando hasta conseguir las 9 casillas para el Bingo.
        </p>
      )}

      {partida.bingo && (
        <p className="aviso aviso-ok" role="status">
          ¡BINGO! Has completado las 9 casillas válidas. Estado de la partida: Completada.
        </p>
      )}

      {aviso && (
        <p className="aviso aviso-alerta" role="status">
          {aviso}
        </p>
      )}

      {error && (
        <p className="aviso aviso-error" role="alert">
          {error}
        </p>
      )}

      <div className="controles-sorteo">
        <ReproductorAudio
          key={
            partida.cancion_actual
              ? `${partida.cancion_actual.cancion_id}-${partida.cancion_actual.posicion_sorteo}`
              : 'sin-cancion'
          }
          cancion={partida.cancion_actual}
        />

        <div className="acciones-fila">
          <button
            type="button"
            className="btn"
            onClick={manejarAvanzar}
            disabled={ocupada || finalizada || partida.ronda >= partida.total_sorteo}
          >
            {ocupada ? 'Actualizando...' : 'Avanzar sorteo (siguiente canción)'}
          </button>

          <a
            className="btn btn-secundario"
            href={`http://localhost:8093/php/carton.php?id=${partida.id}`}
          >
            Ver esta partida en PHP/HTML
          </a>
        </div>
      </div>

      {partida.cancion_actual && (
        <p className="texto-suave" role="status">
          Última canción sorteada (Ronda {partida.ronda}):{' '}
          <strong>{partida.cancion_actual.title}</strong> — {partida.cancion_actual.artist}{' '}
          ({partida.cancion_actual.en_carton ? 'Está en tu cartón' : 'No está en tu cartón'})
        </p>
      )}

      <Carton
        canciones={partida.carton}
        titulo="Tu cartón 3 × 3"
        enPartida
        partidaFinalizada={finalizada}
        ocupada={ocupada}
        onMarcar={manejarMarcar}
      />

      {partida.sorteadas?.length > 0 && (
        <details className="sorteo-historial">
          <summary>Canciones que han salido en el sorteo ({partida.sorteadas.length})</summary>
          <ol className="lista-sorteadas">
            {partida.sorteadas.map((s) => (
              <li key={s.posicion_sorteo}>
                <strong>{s.title}</strong> — {s.artist} ({obtenerEmocion(s.emotion_slug).nombre}) ·{' '}
                {s.en_carton ? `En cartón (#${s.posicion})` : 'Fuera del cartón'}
              </li>
            ))}
          </ol>
        </details>
      )}
    </section>
  );
}
