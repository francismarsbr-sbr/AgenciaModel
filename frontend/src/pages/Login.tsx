import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';

function getLoginError(err: unknown): string {
  const axiosErr = err as {
    response?: { status?: number; data?: { message?: string; errors?: Record<string, string[]> } };
  };

  if (!axiosErr.response) {
    return 'No se pudo conectar con el servidor. Verifica que el backend esté activo.';
  }

  if (axiosErr.response.status === 401) {
    return 'Verifica tu email y contraseña.';
  }

  if (axiosErr.response.data?.message) {
    return axiosErr.response.data.message;
  }

  if (axiosErr.response.data?.errors) {
    return Object.values(axiosErr.response.data.errors).flat().join(' ');
  }

  return 'Intenta de nuevo en unos segundos.';
}

export default function Login() {
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [loading, setLoading] = useState(false);
  const { login } = useAuth();
  const toast = useToast();
  const navigate = useNavigate();

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    try {
      const loggedUser = await login(email.trim(), password);
      toast.success('¡Bienvenida!', `Sesión iniciada como ${loggedUser.nombre}`);
      navigate(loggedUser.rol.slug === 'admin' ? '/admin' : '/dashboard');
    } catch (err) {
      toast.error('No se pudo iniciar sesión', getLoginError(err));
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="form-card">
      <h2>Iniciar sesión</h2>
      <form onSubmit={handleSubmit}>
        <div className="form-group">
          <label>Email</label>
          <input type="email" value={email} onChange={(e) => setEmail(e.target.value)} required autoComplete="email" />
        </div>
        <div className="form-group">
          <label>Contraseña</label>
          <input type="password" value={password} onChange={(e) => setPassword(e.target.value)} required autoComplete="current-password" />
        </div>
        <button type="submit" className="btn-primary" style={{ width: '100%' }} disabled={loading}>
          {loading ? 'Entrando...' : 'Entrar'}
        </button>
      </form>
      <p style={{ marginTop: '0.85rem', textAlign: 'center' }}>
        <Link to="/recuperar-password">¿Olvidaste tu contraseña?</Link>
      </p>
      <p style={{ marginTop: '0.5rem', textAlign: 'center' }}>
        ¿No tienes cuenta? <Link to="/register">Regístrate</Link>
      </p>
    </div>
  );
}
