import Cancion from './Cancion';

export default function Carton({
  canciones = [],
  titulo = 'Cartón 3 × 3',
  enPartida = false,
  partidaFinalizada = false,
  ocupada = false,
  onMarcar,
}) {
  const casillas = canciones.slice(0, 9);

  return (
    <section aria-label={titulo}>
      <h3>{titulo}</h3>
      <div className="carton">
        {casillas.map((cancion, idx) => (
          <Cancion
            key={cancion.id ?? `${cancion.cancion_id}-${idx}`}
            cancion={cancion}
            indice={idx}
            enPartida={enPartida}
            partidaFinalizada={partidaFinalizada}
            ocupada={ocupada}
            onMarcar={onMarcar}
          />
        ))}
      </div>
    </section>
  );
}
