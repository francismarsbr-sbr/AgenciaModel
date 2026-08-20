import { useEffect, useState } from 'react';
import { Link, useNavigate, useParams, useSearchParams } from 'react-router-dom';
import { FadeIn } from '../components/PageTransition';
import VideoCallRoom from '../components/video/VideoCallRoom';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
import { videoService } from '../services/api';
import type { VideoSession } from '../services/api';
import '../components/video/video.css';

export default function VideoSessions() {
  const { user } = useAuth();
  const toast = useToast();
  const navigate = useNavigate();
  const { id } = useParams();
  const [search] = useSearchParams();
  const [sessions, setSessions] = useState<VideoSession[]>([]);
  const [active, setActive] = useState<VideoSession | null>(null);
  const [busy, setBusy] = useState(false);

  const load = () =>
    videoService.list().then((r) => setSessions(r.data.data ?? []));

  useEffect(() => {
    if (!user) return;
    load().catch(() => toast.error('Error', 'No se pudieron cargar las sesiones'));
  }, [user]);

  useEffect(() => {
    if (!id) {
      setActive(null);
      return;
    }
    videoService
      .get(Number(id))
      .then((r) => setActive(r.data))
      .catch(() => toast.error('Sesión', 'No encontrada'));
  }, [id]);

  useEffect(() => {
    const modelId = search.get('model_id');
    if (!user || user.rol.slug !== 'cliente' || !modelId || id) return;

    (async () => {
      setBusy(true);
      try {
        const { data } = await videoService.create({ model_id: Number(modelId) });
        toast.success('Sesión creada', `Prepago estimado: $${data.config.prepaid_cost}`);
        navigate(`/video/${data.session.id}`, { replace: true });
      } catch (err) {
        const msg = (err as { response?: { data?: { message?: string } } })?.response?.data?.message;
        toast.error('No se pudo crear', msg || 'Intenta de nuevo');
      } finally {
        setBusy(false);
      }
    })();
  }, [search, user, id]);

  if (!user) {
    return (
      <div className="form-card">
        <p>
          Debes <Link to="/login">iniciar sesión</Link>.
        </p>
      </div>
    );
  }

  if (active && active.status === 'active') {
    return (
      <VideoCallRoom
        session={active}
        onSessionChange={setActive}
        onEnded={() => {
          setActive(null);
          navigate('/video');
          load();
        }}
      />
    );
  }

  const startCall = async (session: VideoSession) => {
    setBusy(true);
    try {
      const { data } = await videoService.start(session.id);
      setActive(data.session);
      navigate(`/video/${session.id}`);
      toast.success('En vivo', 'Prepago retenido. Cobro por minuto activo.');
    } catch (err) {
      const msg = (err as { response?: { data?: { message?: string } } })?.response?.data?.message;
      toast.error('No se pudo iniciar', msg || 'Revisa tu saldo');
    } finally {
      setBusy(false);
    }
  };

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Videollamadas</h1>
        <p className="page-subtitle">
          WebRTC P2P + Laravel Reverb (gratis). Prepago en wallet, cobro/min y propinas en tiempo real.
        </p>
      </FadeIn>

      {busy && <p style={{ color: 'var(--text-secondary)' }}>Procesando…</p>}

      {active && active.status === 'scheduled' && (
        <div className="card" style={{ marginTop: '1.5rem', maxWidth: 520 }}>
          <h3>Sesión #{active.id} lista</h3>
          <p>
            Tarifa: ${active.rate_per_minute}/min · Prepago: {active.prepaid_minutes} min
          </p>
          <p style={{ fontSize: '0.85rem', color: 'var(--text-secondary)' }}>
            Al iniciar se retienen {active.prepaid_minutes} × ${active.rate_per_minute} de tu wallet.
          </p>
          <button type="button" className="btn-primary" disabled={busy} onClick={() => startCall(active)}>
            Iniciar videollamada
          </button>
        </div>
      )}

      <div className="grid" style={{ marginTop: '2rem' }}>
        {sessions.map((s) => (
          <div key={s.id} className="card">
            <span className={`badge ${s.status}`}>{s.status}</span>
            <p>
              <strong>
                {user.rol.slug === 'cliente'
                  ? `${s.model?.nombre || ''} ${s.model?.apellido || ''}`
                  : `${s.client?.nombre || ''} ${s.client?.apellido || ''}`}
              </strong>
            </p>
            <p>
              ${s.rate_per_minute}/min · facturado ${s.billed_amount}
            </p>
            <div style={{ display: 'flex', gap: '0.5rem', marginTop: '0.75rem' }}>
              {s.status === 'scheduled' && (
                <button type="button" className="btn-primary btn-sm" onClick={() => startCall(s)}>
                  Iniciar
                </button>
              )}
              {s.status === 'active' && (
                <Link className="btn-primary btn-sm" to={`/video/${s.id}`}>
                  Entrar
                </Link>
              )}
              {s.status === 'scheduled' && (
                <button
                  type="button"
                  className="btn-link"
                  onClick={async () => {
                    await videoService.cancel(s.id);
                    load();
                  }}
                >
                  Cancelar
                </button>
              )}
            </div>
          </div>
        ))}
      </div>

      {sessions.length === 0 && (
        <p style={{ color: 'var(--text-secondary)', marginTop: '1rem' }}>
          {user.rol.slug === 'cliente' ? (
            <>
              Elige una <Link to="/modelos">modelo</Link> y pulsa “Videollamada”.
            </>
          ) : (
            'Cuando un cliente te solicite una llamada, aparecerá aquí.'
          )}
        </p>
      )}
    </div>
  );
}
