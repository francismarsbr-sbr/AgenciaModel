import { useEffect, useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import api, { ubicacionService } from '../services/api';
import type { CiudadEstado, Pais } from '../services/api';
import { useToast } from '../context/ToastContext';

function getValidationErrors(err: unknown): string[] {
  const data = (err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } })
    ?.response?.data;

  if (data?.errors) {
    return Object.values(data.errors).flat();
  }

  if (data?.message) {
    return [data.message];
  }

  return ['Error al registrar. Revisa los datos.'];
}

export default function Register() {
  const [form, setForm] = useState({
    nombre: '',
    apellido: '',
    email: '',
    password: '',
    password_confirmation: '',
    rol: 'cliente',
    pais_id: '',
    ciudad_estado_id: '',
  });
  const [paises, setPaises] = useState<Pais[]>([]);
  const [ciudades, setCiudades] = useState<CiudadEstado[]>([]);
  const [loadingCiudades, setLoadingCiudades] = useState(false);
  const toast = useToast();
  const navigate = useNavigate();

  useEffect(() => {
    ubicacionService.paises().then((r) => setPaises(r.data));
  }, []);

  useEffect(() => {
    if (!form.pais_id) {
      setCiudades([]);
      return;
    }

    setLoadingCiudades(true);
    ubicacionService
      .ciudadesEstados(Number(form.pais_id))
      .then((r) => setCiudades(r.data))
      .finally(() => setLoadingCiudades(false));
  }, [form.pais_id]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement | HTMLSelectElement>) => {
    const { name, value } = e.target;

    if (name === 'pais_id') {
      setForm({ ...form, pais_id: value, ciudad_estado_id: '' });
      return;
    }

    setForm({ ...form, [name]: value });
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!form.pais_id || !form.ciudad_estado_id) {
      toast.warning('Faltan datos', 'Selecciona país y ciudad/estado.');
      return;
    }

    try {
      const { data } = await api.post('/register', {
        ...form,
        pais_id: Number(form.pais_id),
        ciudad_estado_id: Number(form.ciudad_estado_id),
      });
      localStorage.setItem('token', data.token);
      toast.success('Cuenta creada', `Bienvenida, ${data.user.nombre}`);
      navigate('/dashboard');
      window.location.reload();
    } catch (err: unknown) {
      const messages = getValidationErrors(err);
      toast.error('No se pudo registrar', messages[0]);
      messages.slice(1).forEach((m) => toast.warning('Revisa', m));
    }
  };

  return (
    <div className="form-card">
      <h2>Crear cuenta</h2>
      <form onSubmit={handleSubmit}>
        <div className="form-group">
          <label>Nombre</label>
          <input name="nombre" value={form.nombre} onChange={handleChange} required />
        </div>
        <div className="form-group">
          <label>Apellido</label>
          <input name="apellido" value={form.apellido} onChange={handleChange} required />
        </div>
        <div className="form-group">
          <label>Email</label>
          <input name="email" type="email" value={form.email} onChange={handleChange} required />
        </div>
        <div className="form-group">
          <label>Contraseña (mínimo 8 caracteres)</label>
          <input name="password" type="password" value={form.password} onChange={handleChange} required minLength={8} />
        </div>
        <div className="form-group">
          <label>Confirmar contraseña</label>
          <input name="password_confirmation" type="password" value={form.password_confirmation} onChange={handleChange} required minLength={8} />
        </div>
        <div className="form-group">
          <label>Tipo de cuenta</label>
          <select name="rol" value={form.rol} onChange={handleChange}>
            <option value="cliente">Cliente</option>
            <option value="modelo">Modelo</option>
          </select>
        </div>
        <div className="form-group">
          <label>País</label>
          <select name="pais_id" value={form.pais_id} onChange={handleChange} required>
            <option value="">Selecciona un país</option>
            {paises.map((p) => (
              <option key={p.id} value={p.id}>{p.nombre}</option>
            ))}
          </select>
        </div>
        <div className="form-group">
          <label>Ciudad / Estado</label>
          <select
            name="ciudad_estado_id"
            value={form.ciudad_estado_id}
            onChange={handleChange}
            required
            disabled={!form.pais_id || loadingCiudades}
          >
            <option value="">
              {!form.pais_id
                ? 'Primero selecciona un país'
                : loadingCiudades
                  ? 'Cargando ciudades...'
                  : 'Selecciona ciudad/estado'}
            </option>
            {ciudades.map((c) => (
              <option key={c.id} value={c.id}>{c.nombre}</option>
            ))}
          </select>
        </div>
        <button type="submit" className="btn-primary" style={{ width: '100%' }}>
          Registrarse
        </button>
      </form>
      <p style={{ marginTop: '1rem', textAlign: 'center' }}>
        ¿Ya tienes cuenta? <Link to="/login">Inicia sesión</Link>
      </p>
    </div>
  );
}
