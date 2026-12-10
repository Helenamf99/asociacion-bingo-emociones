
import Cancion from './Cancion';

function Carton() {
    const canciones = [
        { id: 1, title: 'Brisa de verano', artist: 'Artista 1', theme_slug: 'naturaleza', emotion_slug: 'calma' },
        { id: 2, title: 'Luces de ciudad', artist: 'Artista 2', theme_slug: 'ciudad', emotion_slug: 'energia' },
        { id: 3, title: 'Un día especial', artist: 'Artista 3', theme_slug: 'celebracion', emotion_slug: 'alegria' },
        { id: 4, title: 'Lluvia tranquila', artist: 'Artista 4', theme_slug: 'naturaleza', emotion_slug: 'calma' },
        { id: 5, title: 'Ritmo nocturno', artist: 'Artista 5', theme_slug: 'ciudad', emotion_slug: 'energia' },
        { id: 6, title: 'Sonrisas', artist: 'Artista 6', theme_slug: 'celebracion', emotion_slug: 'alegria' },
        { id: 7, title: 'Paseo por el bosque', artist: 'Artista 7', theme_slug: 'naturaleza', emotion_slug: 'calma' },
        { id: 8, title: 'Noche de fiesta', artist: 'Artista 8', theme_slug: 'celebracion', emotion_slug: 'alegria' },
        { id: 9, title: 'Prueba', artist: 'Artista 9', theme_slug: 'ciudad', emotion_slug: 'energia' }
    ];

    return (
        <section>
            <h1>Cartón de bingo musical</h1>

            <div className="carton">
                {canciones.map((cancion) => (
                    <Cancion key={cancion.id} cancion={cancion} />
                ))}
            </div>
        </section>
    );
}

export default Carton;
