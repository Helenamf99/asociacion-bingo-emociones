import { useEffect, useRef, useState } from 'react';
import { obtenerEmocion } from '../lib/emociones';

const NOTAS_EMOCION = {
  alegria: [523.25, 659.25, 783.99, 1046.5],
  calma: [261.63, 329.63, 392.0, 493.88],
  energia: [440.0, 554.37, 659.25, 880.0],
  enfado: [220.0, 233.08, 293.66, 329.63],
  esperanza: [349.23, 440.0, 523.25, 698.46],
  euforia: [587.33, 739.99, 880.0, 1174.66],
  melancolia: [246.94, 293.66, 369.99, 440.0],
  nostalgia: [293.66, 349.23, 440.0, 523.25],
  romanticismo: [329.63, 415.3, 493.88, 659.25],
  sorpresa: [392.0, 493.88, 622.25, 783.99],
  ternura: [349.23, 440.0, 587.33, 698.46],
  tristeza: [220.0, 261.63, 329.63, 392.0],
};

export default function ReproductorAudio({ cancion }) {
  const [estadoAudio, setEstadoAudio] = useState('detenido'); // 'detenido' | 'reproduciendo' | 'pausado'
  const audioRef = useRef(null);
  const ctxRef = useRef(null);
  const timerRef = useRef(null);
  const pasoRef = useRef(0);

  function detenerSintetizador() {
    if (timerRef.current) {
      clearInterval(timerRef.current);
      timerRef.current = null;
    }
    if (ctxRef.current && ctxRef.current.state === 'running') {
      ctxRef.current.suspend().catch(() => {});
    }
  }

  function detenerTodo() {
    if (audioRef.current) {
      audioRef.current.pause();
      audioRef.current.currentTime = 0;
    }
    detenerSintetizador();
    pasoRef.current = 0;
    setEstadoAudio('detenido');
  }

  // Al desmontar (o cambiar de canción mediante key), detiene los recursos externos sin autoplay.
  useEffect(() => {
    const audioEl = audioRef.current;
    return () => {
      if (audioEl) {
        audioEl.pause();
        audioEl.currentTime = 0;
      }
      detenerSintetizador();
    };
  }, []);

  if (!cancion) {
    return (
      <div className="reproductor" aria-label="Reproductor de audio">
        <p className="texto-suave">
          Audio: <strong>Sin canción sorteada</strong>. Pulsa «Avanzar sorteo» para escuchar la primera canción.
        </p>
      </div>
    );
  }

  const emocionInfo = obtenerEmocion(cancion.emotion_slug);
  const tieneArchivo = typeof cancion.audio_path === 'string' && cancion.audio_path.startsWith('/audio/');

  function reproducirNotaSintetica() {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;

    if (!ctxRef.current) {
      ctxRef.current = new AudioCtx();
    }
    const ctx = ctxRef.current;
    if (ctx.state === 'suspended') {
      ctx.resume().catch(() => {});
    }

    const notas = NOTAS_EMOCION[cancion.emotion_slug] ?? NOTAS_EMOCION.calma;
    const freq = notas[pasoRef.current % notas.length];
    pasoRef.current += 1;

    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = 'sine';
    osc.frequency.setValueAtTime(freq, ctx.currentTime);
    gain.gain.setValueAtTime(0.08, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.42);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start();
    osc.stop(ctx.currentTime + 0.45);
  }

  async function manejarReproducir() {
    if (tieneArchivo && audioRef.current) {
      try {
        await audioRef.current.play();
        setEstadoAudio('reproduciendo');
      } catch {
        setEstadoAudio('detenido');
      }
      return;
    }

    detenerSintetizador();
    reproducirNotaSintetica();
    timerRef.current = setInterval(reproducirNotaSintetica, 550);
    setEstadoAudio('reproduciendo');
  }

  function manejarPausar() {
    if (tieneArchivo && audioRef.current) {
      audioRef.current.pause();
    }
    detenerSintetizador();
    setEstadoAudio('pausado');
  }

  const etiquetaEstado =
    estadoAudio === 'reproduciendo'
      ? 'Reproduciendo'
      : estadoAudio === 'pausado'
        ? 'En pausa'
        : 'Detenido';

  return (
    <div className="reproductor" aria-label="Reproductor de muestra musical">
      <div className="reproductor-info">
        <div>
          <span className="etiqueta-suave">
            {tieneArchivo ? 'Audio autorizado' : 'Muestra sintética autorizada (sin MP3 externo)'}
          </span>
          <p className="reproductor-titulo">
            <strong>{cancion.title}</strong> — {cancion.artist} ({emocionInfo.nombre})
          </p>
        </div>
        <span className={`badge-estado estado-${estadoAudio}`} role="status">
          Estado audio: {etiquetaEstado}
        </span>
      </div>

      {tieneArchivo && (
        <audio
          ref={audioRef}
          src={cancion.audio_path}
          onEnded={() => setEstadoAudio('detenido')}
        />
      )}

      <div className="acciones-fila">
        <button
          type="button"
          className="btn"
          onClick={manejarReproducir}
          disabled={estadoAudio === 'reproduciendo'}
        >
          Reproducir
        </button>
        <button
          type="button"
          className="btn btn-secundario"
          onClick={manejarPausar}
          disabled={estadoAudio !== 'reproduciendo'}
        >
          Pausar
        </button>
        <button
          type="button"
          className="btn btn-secundario"
          onClick={detenerTodo}
          disabled={estadoAudio === 'detenido'}
        >
          Detener
        </button>
      </div>
    </div>
  );
}
