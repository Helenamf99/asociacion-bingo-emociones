import { useState } from 'react';
import { cerrarSesion, iniciarSesion, registrarUsuario } from '../lib/api';

export default function AuthPanel({ usuario, csrf, onAuthChange }) {
  const [pestana, setPestana] = useState('login');
  const [nombre, setNombre] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [cargando, setCargando] = useState(false);
  const [error, setError] = useState('');

  async function manejarSubmit(evento) {
    evento.preventDefault();
    setCargando(true);
    setError('');

    try {
      const datos =
        pestana === 'register'
          ? await registrarUsuario({ nombre, email, password })
          : await iniciarSesion({ email, password });

      setPassword('');
      onAuthChange({ usuario: datos.user, csrf: datos.csrf_token });
    } catch (e) {
      setError(e.message);
    } finally {
      setCargando(false);
    }
  }

  async function manejarLogout() {
    setCargando(true);
    setError('');
    try {
      await cerrarSesion(csrf);
      onAuthChange({ usuario: null, csrf: null });
    } catch (e) {
      setError(e.message);
    } finally {
      setCargando(false);
    }
  }

  if (usuario) {
    return (
      <section className="tarjeta auth-barra" aria-label="Cuenta conectada">
        <div>
          <span className="etiqueta-suave">Sesión activa</span>
          <p className="auth-usuario">
            <strong>{usuario.nombre}</strong> ({usuario.email})
          </p>
        </div>
        <div className="acciones-fila">
          <a className="btn btn-secundario" href="http://localhost:8093/php/carton.php">
            Vista PHP/HTML
          </a>
          <button
            type="button"
            className="btn btn-secundario"
            onClick={manejarLogout}
            disabled={cargando}
          >
            {cargando ? 'Saliendo...' : 'Cerrar sesión'}
          </button>
        </div>
        {error && (
          <p className="aviso aviso-error" role="alert">
            {error}
          </p>
        )}
      </section>
    );
  }

  return (
    <section className="tarjeta" aria-label="Acceso de participante">
      <div className="tabs" role="tablist" aria-label="Tipo de acceso">
        <button
          type="button"
          role="tab"
          aria-selected={pestana === 'login'}
          className={`tab ${pestana === 'login' ? 'tab-activa' : ''}`}
          onClick={() => {
            setPestana('login');
            setError('');
          }}
        >
          Iniciar sesión
        </button>
        <button
          type="button"
          role="tab"
          aria-selected={pestana === 'register'}
          className={`tab ${pestana === 'register' ? 'tab-activa' : ''}`}
          onClick={() => {
            setPestana('register');
            setError('');
          }}
        >
          Registrarse
        </button>
      </div>

      <form onSubmit={manejarSubmit} className="formulario">
        {pestana === 'register' && (
          <div className="campo">
            <label htmlFor="auth-nombre">Nombre o alias</label>
            <input
              id="auth-nombre"
              type="text"
              value={nombre}
              onChange={(e) => setNombre(e.target.value)}
              required
              minLength={2}
              autoComplete="name"
            />
          </div>
        )}

        <div className="campo">
          <label htmlFor="auth-email">Correo electrónico</label>
          <input
            id="auth-email"
            type="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
            autoComplete="email"
          />
        </div>

        <div className="campo">
          <label htmlFor="auth-password">Contraseña</label>
          <input
            id="auth-password"
            type="password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            required
            minLength={6}
            autoComplete={pestana === 'register' ? 'new-password' : 'current-password'}
          />
        </div>

        <button type="submit" className="btn" disabled={cargando}>
          {cargando
            ? 'Procesando...'
            : pestana === 'register'
              ? 'Crear cuenta y entrar'
              : 'Entrar'}
        </button>

        {error && (
          <p className="aviso aviso-error" role="alert">
            {error}
          </p>
        )}
      </form>
    </section>
  );
}
