export async function api(ruta, opciones = {}) {
  let respuesta;
  try {
    respuesta = await fetch(ruta, {
      ...opciones,
      credentials: 'same-origin',
    });
  } catch {
    throw new Error('No hay conexión con el servidor PHP');
  }

  let json;
  try {
    json = await respuesta.json();
  } catch {
    throw new Error('PHP no devolvió un JSON válido');
  }

  if (!respuesta.ok || json?.ok !== true) {
    const error = new Error(json?.error?.message ?? `Error HTTP ${respuesta.status}`);
    error.status = respuesta.status;
    error.code = json?.error?.code ?? 'HTTP_ERROR';
    throw error;
  }

  return json.data;
}

export function postJson(ruta, datos, csrf = null) {
  const headers = { 'Content-Type': 'application/json' };
  if (csrf) {
    headers['X-CSRF-Token'] = csrf;
  }
  return api(ruta, {
    method: 'POST',
    headers,
    body: JSON.stringify(datos),
  });
}

export function obtenerCatalogo() {
  return api('/api/catalogo.php');
}

export function comprobarDisponibilidad({ modo, emotion, secondEmotion = null, themes = [] }) {
  return postJson('/api/disponibilidad.php', {
    modo,
    emotion,
    second_emotion: secondEmotion,
    themes,
  });
}

export function obtenerSesion() {
  return api('/api/session.php');
}

export function registrarUsuario({ nombre, email, password }) {
  return postJson('/api/register.php', { nombre, email, password });
}

export function iniciarSesion({ email, password }) {
  return postJson('/api/login.php', { email, password });
}

export function cerrarSesion(csrf) {
  return postJson('/api/logout.php', {}, csrf);
}

export function crearPartida({ modo, emotion, secondEmotion = null, themes = [], requestId }, csrf) {
  return postJson(
    '/api/partidas/crear.php',
    {
      modo,
      emotion,
      second_emotion: secondEmotion,
      themes,
      request_id: requestId,
    },
    csrf,
  );
}

export function listarPartidas() {
  return api('/api/partidas/listar.php');
}

export function leerPartida(id) {
  return api(`/api/partidas/leer.php?id=${encodeURIComponent(id)}`);
}

export function avanzarSorteo(id, version, csrf) {
  return postJson('/api/partidas/avanzar.php', { id, version }, csrf);
}

export function marcarCasilla(id, version, posicion, csrf) {
  return postJson('/api/partidas/marcar.php', { id, version, posicion }, csrf);
}
