import { useEffect, useState } from 'react';
import './App.css';
import {
  leerPartida,
  listarPartidas,
  obtenerCatalogo,
  obtenerSesion,
} from './lib/api';
import { obtenerEmocion } from './lib/emociones';
import AuthPanel from './components/AuthPanel';
import SelectorEmocion from './components/SelectorEmocion';
import PartidaActiva from './components/PartidaActiva';
import HistorialPartidas from './components/HistorialPartidas';
import Carton from './components/Carton';

export default function App() {
  const [catalogo, setCatalogo] = useState([]);
  const [cargandoCatalogo, setCargandoCatalogo] = useState(true);
  const [errorCatalogo, setErrorCatalogo] = useState('');

  const [usuario, setUsuario] = useState(null);
  const [csrf, setCsrf] = useState(null);
  const [cargandoSesion, setCargandoSesion] = useState(true);

  const [historial, setHistorial] = useState([]);
  const [cargandoHistorial, setCargandoHistorial] = useState(false);
  const [partidaActiva, setPartidaActiva] = useState(null);
  const [errorPartida, setErrorPartida] = useState('');

  const [seleccionVisual, setSeleccionVisual] = useState({
    modo: 'mixto',
    emotion: 'romanticismo',
    secondEmotion: 'enfado',
  });

  async function cargarHistorialYUltima(abrirPrimera = true) {
    setCargandoHistorial(true);
    setErrorPartida('');
    try {
      const lista = await listarPartidas();
      setHistorial(lista);
      if (abrirPrimera && lista.length > 0) {
        const detalle = await leerPartida(lista[0].id);
        setPartidaActiva(detalle);
      } else if (lista.length === 0) {
        setPartidaActiva(null);
      }
    } catch (e) {
      setErrorPartida(e.message);
    } finally {
      setCargandoHistorial(false);
    }
  }

  useEffect(() => {
    let vigente = true;

    Promise.all([
      obtenerCatalogo().catch((e) => {
        if (vigente) setErrorCatalogo(e.message);
        return [];
      }),
      obtenerSesion().catch(() => ({ authenticated: false, user: null, csrf_token: null })),
    ]).then(async ([canciones, sesion]) => {
      if (!vigente) return;
      setCatalogo(canciones);
      setCargandoCatalogo(false);

      if (sesion.authenticated && sesion.user) {
        setUsuario(sesion.user);
        setCsrf(sesion.csrf_token);
        await cargarHistorialYUltima(true);
      }
      if (vigente) {
        setCargandoSesion(false);
      }
    });

    return () => {
      vigente = false;
    };
  }, []);

  async function manejarCambioAuth({ usuario: nuevoUsuario, csrf: nuevoCsrf }) {
    setUsuario(nuevoUsuario);
    setCsrf(nuevoCsrf);
    if (nuevoUsuario) {
      await cargarHistorialYUltima(true);
    } else {
      setHistorial([]);
      setPartidaActiva(null);
    }
  }

  async function manejarPartidaCreada(partida) {
    setPartidaActiva(partida);
    await cargarHistorialYUltima(false);
  }

  async function manejarSeleccionarPartida(id) {
    setErrorPartida('');
    try {
      const detalle = await leerPartida(id);
      setPartidaActiva(detalle);
    } catch (e) {
      setErrorPartida(e.message);
    }
  }

  function manejarPartidaActualizada(partida) {
    setPartidaActiva(partida);
    setHistorial((prev) =>
      prev.map((item) =>
        item.id === partida.id
          ? {
              ...item,
              ronda: partida.ronda,
              marcadas: partida.marcadas,
              linea: partida.linea,
              bingo: partida.bingo,
              estado: partida.estado,
              version: partida.version,
            }
          : item,
      ),
    );
  }

  const emoPrincipal = partidaActiva
    ? obtenerEmocion(partidaActiva.emotion_slug)
    : obtenerEmocion(seleccionVisual.emotion);
  const emoSecundaria = partidaActiva
    ? (partidaActiva.second_emotion_slug ? obtenerEmocion(partidaActiva.second_emotion_slug) : null)
    : (seleccionVisual.modo === 'mixto' && seleccionVisual.secondEmotion
        ? obtenerEmocion(seleccionVisual.secondEmotion)
        : null);

  const estiloTema = {
    '--tema-1': emoPrincipal.color,
    '--tema-2': emoSecundaria ? emoSecundaria.color : emoPrincipal.color,
  };

  return (
    <main className="contenedor" style={estiloTema}>
      <header className="cabecera-app">
        <div>
          <h1>Bingo musical por temas y emociones</h1>
          <p className="cabecera-sub">
            Cartón 3 × 3 · Sorteo 9 a 15 canciones · Reglas verificadas en servidor PHP
          </p>
        </div>
        <div className="cabecera-badges">
          <span className="pill-clara">{emoPrincipal.nombre}</span>
          {emoSecundaria && <span className="pill-clara">+ {emoSecundaria.nombre}</span>}
          <span className="pill-clara">{catalogo.length} canciones activas</span>
        </div>
      </header>

      {cargandoSesion ? (
        <p className="tarjeta" role="status">Comprobando sesión...</p>
      ) : (
        <AuthPanel usuario={usuario} csrf={csrf} onAuthChange={manejarCambioAuth} />
      )}

      {cargandoCatalogo && <p className="tarjeta" role="status">Cargando catálogo de canciones...</p>}
      {errorCatalogo && (
        <p className="aviso aviso-error" role="alert">
          Error al cargar el catálogo: {errorCatalogo}
        </p>
      )}

      {errorPartida && (
        <p className="aviso aviso-error" role="alert">
          {errorPartida}
        </p>
      )}

      {usuario && partidaActiva && (
        <PartidaActiva
          partida={partidaActiva}
          csrf={csrf}
          onPartidaActualizada={manejarPartidaActualizada}
        />
      )}

      <SelectorEmocion
        catalogo={catalogo}
        usuario={usuario}
        csrf={csrf}
        onPartidaCreada={manejarPartidaCreada}
        onSeleccionVisual={setSeleccionVisual}
      />

      {usuario ? (
        <HistorialPartidas
          partidas={historial}
          activaId={partidaActiva?.id ?? null}
          cargando={cargandoHistorial}
          onSeleccionar={manejarSeleccionarPartida}
          onRecargar={() => cargarHistorialYUltima(false)}
        />
      ) : (
        !cargandoCatalogo &&
        !errorCatalogo &&
        catalogo.length > 0 && (
          <section className="tarjeta">
            <Carton
              canciones={catalogo.slice(0, 9)}
              titulo="Muestra del catálogo en cartón 3 × 3 (inicia sesión para jugar)"
            />
          </section>
        )
      )}
    </main>
  );
}
