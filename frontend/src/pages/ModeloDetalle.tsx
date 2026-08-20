import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { catalogService, modeloService, reservaService } from '../services/api';
import type { Servicio, User } from '../services/api';
import { useAuth } from '../context/AuthContext';
import PortafolioGallery from '../components/PortafolioGallery';
import { FadeIn } from '../components/PageTransition';
import { useToast } from '../context/ToastContext';

export default function ModeloDetalle() {
  const { id } = useParams();
  const [modelo, setModelo] = useState<User | null>(null);
  const [servicios, setServicios] = useState<Servicio[]>([]);
  const [servicioId, setServicioId] = useState('');
  const [fecha, setFecha] = useState('');
  const [notas, setNotas] = useState('');
  const { user } = useAuth();
  const toast = useToast();
  const navigate = useNavigate();

  const modeloId = Number(id);
  const esPerfilPropio = Boolean(user && user.id === modeloId);
  const puedeReservar = Boolean(user && user.rol.slug === 'cliente' && !esPerfilPropio);

  useEffect(() => {
    if (id) modeloService.get(Number(id)).then((r) => setModelo(r.data));
    catalogService.servicios().then((r) => setServicios(r.data));
  }, [id]);

  useEffect(() => {
    if (user && id && user.rol.slug === 'modelo' && user.id === Number(id)) {
      navigate('/dashboard', { replace: true });
    }
  }, [user, id, navigate]);

  const reservar = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!user) {
      toast.info('Inicia sesión', 'Necesitas una cuenta para reservar');
      navigate('/login');
      return;
    }

    if (esPerfilPropio) {
      toast.warning('Acción no permitida', 'No puedes reservarte a ti misma');
      return;
    }

    if (user.rol.slug === 'modelo') {
      toast.warning('Rol incorrecto', 'Las modelos no pueden crear reservas');
      return;
    }

    try {
      await reservaService.create({
        modelo_id: modeloId,
        servicio_id: Number(servicioId),
        programado_en: fecha,
        notas,
      });
      toast.success('Reserva creada', 'Tu solicitud quedó pendiente de confirmación');
      setTimeout(() => navigate('/reservas'), 900);
    } catch (err) {
      const data = (err as { response?: { data?: { message?: string } } })?.response?.data;
      toast.error('No se pudo reservar', data?.message || 'Revisa la fecha y el servicio');
    }
  };

  if (!modelo) return <p style={{ color: 'var(--text-secondary)' }}>Cargando...</p>;

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">{modelo.nombre} {modelo.apellido}</h1>
        <p className="page-subtitle">{modelo.perfil?.categoria?.nombre || 'Modelo profesional'}</p>
      </FadeIn>

      <div className="card" style={{ marginTop: '2rem', marginBottom: '2rem' }}>
        <PortafolioGallery
          modeloId={modelo.id}
          inline={modelo.perfil?.portafolioItems || modelo.perfil?.portafolio_items}
        />
      </div>

      <div className="grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
        <div className="card">
          <h3>Perfil profesional</h3>
          <p><strong>Categoría:</strong> {modelo.perfil?.categoria?.nombre || '—'}</p>
          <p><strong>Medidas:</strong> {modelo.perfil?.medidas || '—'} <span style={{ color: 'var(--text-muted)', fontSize: '0.8rem' }}>(altura / busto-cintura-cadera)</span></p>
          <p><strong>Ojos:</strong> {modelo.perfil?.color_ojos || '—'}</p>
          <p><strong>Cabello:</strong> {modelo.perfil?.color_cabello || '—'}</p>
          <p><strong>Etnia:</strong> {modelo.perfil?.etnia || '—'}</p>
          <p><strong>Estilo:</strong> {modelo.perfil?.estilo || '—'}</p>
          <p><strong>Idiomas:</strong> {modelo.perfil?.idiomas?.join(', ') || '—'}</p>
          <p>
            <strong>Ubicación:</strong>{' '}
            {modelo.direccion?.ciudadEstado?.nombre || modelo.direccion?.ciudad_estado?.nombre},{' '}
            {modelo.direccion?.pais?.nombre}
          </p>
        </div>

        <div className="card">
          <h3>Reservar sesión</h3>

          {esPerfilPropio ? (
            <div>
              <p className="error">No puedes reservarte a ti misma.</p>
              <p style={{ color: 'var(--text-secondary)' }}>
                Este es tu perfil público. Gestiona tu portafolio y datos desde{' '}
                <Link to="/dashboard">Mi cuenta</Link>.
              </p>
            </div>
          ) : user?.rol.slug === 'modelo' ? (
            <div>
              <p className="error">Las modelos no pueden crear reservas.</p>
              <p style={{ color: 'var(--text-secondary)' }}>
                Para reservar a otra modelo debes usar una cuenta de cliente.
              </p>
            </div>
          ) : (
            <>
              <form onSubmit={reservar}>
                <div className="form-group">
                  <label>Servicio</label>
                  <select value={servicioId} onChange={(e) => setServicioId(e.target.value)} required>
                    <option value="">Seleccionar</option>
                    {servicios.map((s) => (
                      <option key={s.id} value={s.id}>
                        {s.descripcion} — ${s.precio_base}
                      </option>
                    ))}
                  </select>
                </div>
                <div className="form-group">
                  <label>Fecha y hora</label>
                  <input
                    type="datetime-local"
                    value={fecha}
                    onChange={(e) => setFecha(e.target.value)}
                    required
                  />
                </div>
                <div className="form-group">
                  <label>Notas</label>
                  <textarea value={notas} onChange={(e) => setNotas(e.target.value)} rows={3} />
                </div>
                <button type="submit" className="btn-primary" disabled={!puedeReservar && !!user}>
                  {user ? 'Confirmar reserva' : 'Inicia sesión para reservar'}
                </button>
              </form>
              {user?.rol.slug === 'cliente' && (
                <Link
                  to={`/video?model_id=${modelo.id}`}
                  className="btn-outline"
                  style={{ display: 'inline-block', marginTop: '1rem' }}
                >
                  Videollamada privada
                </Link>
              )}
            </>
          )}
        </div>
      </div>
    </div>
  );
}
