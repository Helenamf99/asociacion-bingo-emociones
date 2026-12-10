
import { useState, useEffect } from 'react';
import Cancion from './Cancion';
import { obtenerCanciones } from '../lib/api';

function Carton() {
    const [canciones, setCanciones] = useState([]);
    const [cargando, setCargando] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        obtenerCanciones()
            .then((datos) => {
                setCanciones(datos);
            })
            .catch((error) => {
                setError(error.message);
            })
            .finally(() => {
                setCargando(false);
            });
    }, []);

    if (cargando) {
        return <p>Cargando canciones...</p>;
    }

    if (error) {
        return <p>Error: {error}</p>;
    }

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
