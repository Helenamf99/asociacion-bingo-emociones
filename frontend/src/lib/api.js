
export async function obtenerCanciones() {
    const respuesta = await fetch('/api/catalogo.php');

    const datos = await respuesta.json();

    if (!respuesta.ok || !datos.ok) {
        throw new Error('No se pudo obtener el catálogo de canciones');
    }

    return datos.data;
}
