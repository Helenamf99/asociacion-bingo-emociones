function Cancion({ cancion }) {
    return (
        <article>
            <h3>{cancion.title}</h3>
            <p>Artista: {cancion.artist}</p>
            <p>Tema: {cancion.theme_slug}</p>
            <p>Emoción: {cancion.emotion_slug}</p>
        </article>
    );
}

export default Cancion;