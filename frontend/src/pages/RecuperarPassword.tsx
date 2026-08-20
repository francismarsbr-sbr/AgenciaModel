import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { authService } from '../services/api';
import { useToast } from '../context/ToastContext';
import { FadeIn } from '../components/PageTransition';

function getApiError(err: unknown): string {
  const data = (err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } })
    ?.response?.data;
  if (data?.errors) return Object.values(data.errors).flat().join(' ');
  return data?.message || 'Ocurrió un error. Intenta de nuevo.';
}

export default function RecuperarPassword() {
  const [paso, setPaso] = useState<1 | 2>(1);
  const [email, setEmail] = useState('');
  const [nombre, setNombre] = useState('');
  const [password, setPassword] = useState('');
  const [passwordConfirmation, setPasswordConfirmation] = useState('');
  const [loading, setLoading] = useState(false);
  const toast = useToast();
  const navigate = useNavigate();

  const verificarCorreo = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    try {
      const { data } = await authService.verificarEmail(email.trim());
      setEmail(data.email);
      setNombre(data.nombre);
      setPaso(2);
      toast.success('Correo encontrado', `Hola ${data.nombre}, crea tu nueva contraseña`);
    } catch (err) {
      toast.error('Correo no válido', getApiError(err));
    } finally {
      setLoading(false);
    }
  };

  const guardarNuevaPassword = async (e: React.FormEvent) => {
    e.preventDefault();

    if (password !== passwordConfirmation) {
      toast.warning('No coinciden', 'La nueva contraseña y la confirmación deben ser iguales');
      return;
    }

    if (password.length < 8) {
      toast.warning('Contraseña corta', 'Debe tener al menos 8 caracteres');
      return;
    }

    setLoading(true);
    try {
      const { data } = await authService.recuperarPassword({
        email: email.trim(),
        password,
        password_confirmation: passwordConfirmation,
      });
      toast.success('Contraseña actualizada', data.message);
      navigate('/login');
    } catch (err) {
      toast.error('No se pudo actualizar', getApiError(err));
    } finally {
      setLoading(false);
    }
  };

  return (
    <FadeIn>
      <div className="form-card">
        <h2>Recuperar contraseña</h2>
        <p style={{ color: 'var(--text-secondary)', fontSize: '0.9rem', textAlign: 'center', marginBottom: '1.5rem' }}>
          {paso === 1
            ? 'Ingresa el correo con el que te registraste'
            : `Paso 2 · Nueva contraseña para ${nombre}`}
        </p>

        {paso === 1 ? (
          <form onSubmit={verificarCorreo}>
            <div className="form-group">
              <label>Correo electrónico</label>
              <input
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
                autoComplete="email"
                placeholder="tu@correo.com"
              />
            </div>
            <button type="submit" className="btn-primary" style={{ width: '100%' }} disabled={loading}>
              {loading ? 'Verificando...' : 'Continuar'}
            </button>
          </form>
        ) : (
          <form onSubmit={guardarNuevaPassword}>
            <div className="form-group">
              <label>Correo</label>
              <input type="email" value={email} disabled />
            </div>
            <div className="form-group">
              <label>Nueva contraseña</label>
              <input
                type="password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                required
                minLength={8}
                autoComplete="new-password"
                placeholder="Mínimo 8 caracteres"
              />
            </div>
            <div className="form-group">
              <label>Confirmar nueva contraseña</label>
              <input
                type="password"
                value={passwordConfirmation}
                onChange={(e) => setPasswordConfirmation(e.target.value)}
                required
                minLength={8}
                autoComplete="new-password"
              />
            </div>
            <button type="submit" className="btn-primary" style={{ width: '100%' }} disabled={loading}>
              {loading ? 'Guardando...' : 'Guardar nueva contraseña'}
            </button>
            <button
              type="button"
              className="btn-outline"
              style={{ width: '100%', marginTop: '0.75rem' }}
              onClick={() => {
                setPaso(1);
                setPassword('');
                setPasswordConfirmation('');
              }}
            >
              Cambiar correo
            </button>
          </form>
        )}

        <p style={{ marginTop: '1.25rem', textAlign: 'center' }}>
          <Link to="/login">Volver al inicio de sesión</Link>
        </p>
      </div>
    </FadeIn>
  );
}
