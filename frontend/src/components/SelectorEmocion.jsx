import { useMemo, useState } from 'react';
import { comprobarDisponibilidad, crearPartida } from '../lib/api';
import { EMOCIONES, TEMAS, obtenerEmocion, obtenerTema } from '../lib/emociones';

export default function SelectorEmocion({
  catalogo,
  usuario,
  csrf,
  onPartidaCreada,
  onSeleccionVisual,
}) {
  const [modo, setModo] = useState('mixto');
  const [emocion, setEmocion] = useState('romanticismo');
  const [segundaEmocion, setSegundaEmocion] = useState('enfado');
  const [temas, setTemas] = useState([]);
  const [disponibilidad, setDisponibilidad] = useState(null);
  const [error, setError] = useState('');
  const [cargando, setCargando] = useState(false);

  const temasCatalogo = useMemo(() => {
    const slugs = [...new Set(catalogo.map((c) => c.theme_slug))];
    return slugs.length > 0
      ? slugs.map((slug) => ({ slug, nombre: obtenerTema(slug) }))
      : TEMAS;
  }, [catalogo]);

  const conteosPorEmocion = useMemo(() => {
    const mapa = {};
    for (const e of EMOCIONES) {
      mapa[e.slug] = 0;
    }
    for (const c of catalogo) {
      if (temas.length > 0 && !temas.includes(c.theme_slug)) {
        continue;
      }
      if (mapa[c.emotion_slug] !== undefined) {
        mapa[c.emotion_slug] += 1;
      }
    }
    return mapa;
  }, [catalogo, temas]);

  const minimoPrimera = modo === 'simple' ? 9 : 5;
  const minimoSegunda = 4;

  function actualizarColorVisual(nuevoModo, nuevaE1, nuevaE2) {
    onSeleccionVisual?.({
      modo: nuevoModo,
      emotion: nuevaE1,
      secondEmotion: nuevoModo === 'mixto' ? nuevaE2 : null,
    });
  }

  function alternarTema(slug) {
    setTemas((prev) =>
      prev.includes(slug) ? prev.filter((t) => t !== slug) : [...prev, slug],
    );
    setDisponibilidad(null);
    setError('');
  }

  async function manejarComprobar(evento) {
    evento.preventDefault();
    setCargando(true);
    setError('');
    setDisponibilidad(null);

    try {
      const resultado = await comprobarDisponibilidad({
        modo,
        emotion: emocion,
        secondEmotion: modo === 'mixto' ? segundaEmocion : null,
        themes: temas,
      });
      setDisponibilidad(resultado);
    } catch (e) {
      setError(e.message);
    } finally {
      setCargando(false);
    }
  }

  async function manejarCrearPartida() {
    if (!usuario) {
      setError('Inicia sesión para crear y guardar una partida');
      return;
    }

    setCargando(true);
    setError('');
    setDisponibilidad(null);

    const requestId =
      typeof crypto !== 'undefined' && typeof crypto.randomUUID === 'function'
        ? crypto.randomUUID()
        : `${Date.now()}-${Math.random().toString(16).slice(2)}`;

    try {
      const partida = await crearPartida(
        {
          modo,
          emotion: emocion,
          secondEmotion: modo === 'mixto' ? segundaEmocion : null,
          themes: temas,
          requestId,
        },
        csrf,
      );
      onPartidaCreada?.(partida);
    } catch (e) {
      setError(e.message);
    } finally {
      setCargando(false);
    }
  }

  const e1Info = obtenerEmocion(emocion);
  const e2Info = obtenerEmocion(segundaEmocion);

  return (
    <section className="tarjeta" aria-label="Configurar nueva partida">
      <div className="cabecera-seccion">
        <div>
          <h2>Configurar cartón por emociones y temas</h2>
          <p className="texto-suave">
            Modo simple: 9 canciones de 1 emoción. Modo mix: 5 + 4 casillas de 2 emociones distintas.
          </p>
        </div>
        <div className="muestra-colores" aria-label="Vista previa de colores">
          <span className="pill-emocion" style={{ backgroundColor: e1Info.color }}>
            {e1Info.nombre} ({conteosPorEmocion[emocion] ?? 0})
          </span>
          {modo === 'mixto' && segundaEmocion && (
            <span className="pill-emocion" style={{ backgroundColor: e2Info.color }}>
              {e2Info.nombre} ({conteosPorEmocion[segundaEmocion] ?? 0})
            </span>
          )}
        </div>
      </div>

      <form onSubmit={manejarComprobar} className="formulario">
        <div className="grid-selectores">
          <div className="campo">
            <label htmlFor="selector-modo">Modo de juego</label>
            <select
              id="selector-modo"
              value={modo}
              onChange={(e) => {
                const nuevoModo = e.target.value;
                setModo(nuevoModo);
                setDisponibilidad(null);
                setError('');
                actualizarColorVisual(nuevoModo, emocion, segundaEmocion);
              }}
            >
              <option value="simple">Modo simple (1 emoción · 9 canciones)</option>
              <option value="mixto">Modo mix (2 emociones · 5 + 4 casillas)</option>
            </select>
          </div>

          <div className="campo">
            <label htmlFor="selector-emocion-1">
              Emoción principal (12 emociones · mínimo {minimoPrimera})
            </label>
            <select
              id="selector-emocion-1"
              value={emocion}
              onChange={(e) => {
                const nueva = e.target.value;
                setEmocion(nueva);
                if (segundaEmocion === nueva) {
                  setSegundaEmocion('');
                }
                setDisponibilidad(null);
                setError('');
                actualizarColorVisual(modo, nueva, segundaEmocion === nueva ? '' : segundaEmocion);
              }}
            >
              <option value="">Elige una emoción</option>
              {EMOCIONES.map((item) => {
                const cuenta = conteosPorEmocion[item.slug] ?? 0;
                const insuficiente = cuenta < minimoPrimera;
                return (
                  <option
                    key={item.slug}
                    value={item.slug}
                    disabled={insuficiente}
                  >
                    {item.nombre} ({cuenta} canciones)
                    {insuficiente ? ` · faltan (mín. ${minimoPrimera})` : ''}
                  </option>
                );
              })}
            </select>
          </div>

          {modo === 'mixto' && (
            <div className="campo">
              <label htmlFor="selector-emocion-2">
                Segunda emoción (mínimo {minimoSegunda})
              </label>
              <select
                id="selector-emocion-2"
                value={segundaEmocion}
                onChange={(e) => {
                  const nueva = e.target.value;
                  setSegundaEmocion(nueva);
                  setDisponibilidad(null);
                  setError('');
                  actualizarColorVisual(modo, emocion, nueva);
                }}
              >
                <option value="">Elige una segunda emoción</option>
                {EMOCIONES.map((item) => {
                  const cuenta = conteosPorEmocion[item.slug] ?? 0;
                  const repetida = item.slug === emocion;
                  const insuficiente = cuenta < minimoSegunda;
                  return (
                    <option
                      key={item.slug}
                      value={item.slug}
                      disabled={repetida || insuficiente}
                    >
                      {item.nombre} ({cuenta} canciones)
                      {repetida
                        ? ' · ya elegida'
                        : insuficiente
                          ? ` · faltan (mín. ${minimoSegunda})`
                          : ''}
                    </option>
                  );
                })}
              </select>
            </div>
          )}
        </div>

        <fieldset className="fieldset-temas">
          <legend>Filtrar por temas (opcional · OR entre temas)</legend>
          <div className="chips">
            {temasCatalogo.map((t) => (
              <label key={t.slug} className="chip">
                <input
                  type="checkbox"
                  checked={temas.includes(t.slug)}
                  onChange={() => alternarTema(t.slug)}
                />
                <span>{t.nombre}</span>
              </label>
            ))}
          </div>
        </fieldset>

        <div className="acciones-fila">
          <button type="submit" className="btn btn-secundario" disabled={cargando || !emocion}>
            {cargando ? 'Comprobando...' : 'Comprobar disponibilidad'}
          </button>

          <button
            type="button"
            className="btn"
            onClick={manejarCrearPartida}
            disabled={
              cargando ||
              !usuario ||
              !emocion ||
              (modo === 'mixto' && !segundaEmocion)
            }
          >
            {usuario ? 'Crear partida (3 × 3)' : 'Inicia sesión para crear partida'}
          </button>
        </div>

        {disponibilidad && (
          <p
            className={`aviso ${disponibilidad.available ? 'aviso-ok' : 'aviso-alerta'}`}
            role="status"
          >
            {disponibilidad.message} (Total elegibles: {disponibilidad.total})
          </p>
        )}

        {error && (
          <p className="aviso aviso-error" role="alert">
            {error}
          </p>
        )}
      </form>
    </section>
  );
}
