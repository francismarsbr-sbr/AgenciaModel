import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { catalogService, modeloService, walletService } from '../services/api';
import type { Categoria, Perfil } from '../services/api';
import PortafolioManager from '../components/PortafolioManager';
import { FadeIn } from '../components/PageTransition';
import { formatMedidas, parseMedidas, MEDIDAS_HELP } from '../utils/medidas';
import type { MedidasParts } from '../utils/medidas';
import { useToast } from '../context/ToastContext';

export default function Dashboard() {
  const { user, loading, setUser } = useAuth();
  const toast = useToast();
  const [wallet, setWallet] = useState<{
    balance_fiat?: string;
    balance?: string;
    binance_crypto?: string;
    balance_usdt?: string;
  } | null>(null);
  const [categorias, setCategorias] = useState<Categoria[]>([]);
  const [perfil, setPerfil] = useState<Partial<Perfil>>({});
  const [medidas, setMedidas] = useState<MedidasParts>({
    altura: '',
    busto: '',
    cintura: '',
    cadera: '',
  });

  useEffect(() => {
    if (user) {
      walletService.get().then((r) => setWallet(r.data)).catch(() => {});
      if (user.rol.slug === 'modelo') {
        catalogService.categorias().then((r) => setCategorias(r.data));
        if (user.perfil) {
          setPerfil({
            ...user.perfil,
            categoria_id: user.perfil.categoria_id ?? user.perfil.categoria?.id ?? null,
          });
          setMedidas(parseMedidas(user.perfil.medidas));
        }
      }
    }
  }, [user]);

  const guardarPerfil = async (e: React.FormEvent) => {
    e.preventDefault();

    const medidasFormatted = formatMedidas(medidas);
    if ((medidas.altura || medidas.busto || medidas.cintura || medidas.cadera) && !medidasFormatted) {
      toast.warning('Medidas incompletas', 'Completa altura, busto, cintura y cadera. Ej: 175 / 88-60-90');
      return;
    }

    try {
      const payload = {
        categoria_id: perfil.categoria_id || undefined,
        medidas: medidasFormatted || undefined,
        color_ojos: perfil.color_ojos || undefined,
        color_cabello: perfil.color_cabello || undefined,
        etnia: perfil.etnia || undefined,
        estilo: perfil.estilo || undefined,
      };
      const { data } = await modeloService.updatePerfil(payload);
      setPerfil({
        ...data,
        categoria_id: data.categoria_id ?? data.categoria?.id ?? null,
      });
      setMedidas(parseMedidas(data.medidas));
      if (user) {
        setUser({ ...user, perfil: data });
      }
      toast.success('Perfil actualizado', 'Tus datos profesionales se guardaron correctamente');
    } catch (err) {
      const apiMsg = (err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } })
        ?.response?.data;
      toast.error(
        'No se pudo guardar',
        apiMsg?.errors?.medidas?.join(' ') || apiMsg?.message || 'Revisa los datos e intenta de nuevo'
      );
    }
  };

  if (loading) return <p style={{ color: 'var(--text-secondary)' }}>Cargando...</p>;

  if (!user) {
    return (
      <div className="form-card">
        <p>Debes <Link to="/login">iniciar sesión</Link>.</p>
      </div>
    );
  }

  const preview = formatMedidas(medidas);

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Mi cuenta</h1>
        <p className="page-subtitle">Gestiona tu perfil y portafolio profesional</p>
      </FadeIn>
      <div className="grid" style={{ marginTop: '2rem' }}>
        <div className="card">
          <h3>Datos personales</h3>
          <p><strong>Nombre:</strong> {user.nombre} {user.apellido}</p>
          <p><strong>Email:</strong> {user.email}</p>
          <p><strong>Rol:</strong> {user.rol.nombre}</p>
          <p><strong>Estatus:</strong> {user.estatus}</p>
          {user.direccion && (
            <p>
              <strong>Ubicación:</strong>{' '}
              {user.direccion.ciudadEstado?.nombre || user.direccion.ciudad_estado?.nombre},{' '}
              {user.direccion.pais?.nombre}
            </p>
          )}
        </div>

        {wallet && (
          <div className="card">
            <h3>Wallet</h3>
            <p><strong>USD:</strong> ${wallet.balance_fiat ?? wallet.balance}</p>
            <p><strong>USDT:</strong> {wallet.binance_crypto ?? wallet.balance_usdt}</p>
            <Link to="/wallet" className="btn-primary" style={{ display: 'inline-block', marginTop: '1rem' }}>
              Recargar / ver movimientos
            </Link>
          </div>
        )}

        {user.rol.slug === 'modelo' && (
          <>
            <div className="card" style={{ gridColumn: '1 / -1' }}>
              <PortafolioManager />
            </div>
            <div className="card" style={{ gridColumn: '1 / -1' }}>
              <h3>Editar perfil profesional</h3>
              <form onSubmit={guardarPerfil}>
                <div className="grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
                  <div className="form-group">
                    <label>Categoría</label>
                    <select
                      value={perfil.categoria_id ?? ''}
                      onChange={(e) =>
                        setPerfil({
                          ...perfil,
                          categoria_id: e.target.value ? Number(e.target.value) : null,
                        })
                      }
                    >
                      <option value="">Seleccionar</option>
                      {categorias.map((c) => (
                        <option key={c.id} value={c.id}>{c.nombre}</option>
                      ))}
                    </select>
                  </div>
                  <div className="form-group">
                    <label>Estilo</label>
                    <input
                      value={perfil.estilo || ''}
                      onChange={(e) => setPerfil({ ...perfil, estilo: e.target.value })}
                    />
                  </div>
                </div>

                <div className="medidas-block">
                  <label className="medidas-label">Medidas corporales</label>
                  <p className="medidas-help">{MEDIDAS_HELP}</p>
                  <div className="medidas-grid">
                    <div className="form-group">
                      <label>Altura (cm o m)</label>
                      <input
                        value={medidas.altura}
                        onChange={(e) => setMedidas({ ...medidas, altura: e.target.value })}
                        placeholder="175 o 1.78m"
                        inputMode="decimal"
                      />
                    </div>
                    <div className="form-group">
                      <label>Busto / Pecho</label>
                      <input
                        value={medidas.busto}
                        onChange={(e) => setMedidas({ ...medidas, busto: e.target.value })}
                        placeholder="88"
                        inputMode="decimal"
                      />
                    </div>
                    <div className="form-group">
                      <label>Cintura</label>
                      <input
                        value={medidas.cintura}
                        onChange={(e) => setMedidas({ ...medidas, cintura: e.target.value })}
                        placeholder="60"
                        inputMode="decimal"
                      />
                    </div>
                    <div className="form-group">
                      <label>Cadera</label>
                      <input
                        value={medidas.cadera}
                        onChange={(e) => setMedidas({ ...medidas, cadera: e.target.value })}
                        placeholder="90"
                        inputMode="decimal"
                      />
                    </div>
                  </div>
                  {preview && (
                    <p className="medidas-preview">
                      Vista previa: <strong>{preview}</strong>
                    </p>
                  )}
                </div>

                <div className="grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
                  <div className="form-group">
                    <label>Color de ojos</label>
                    <input
                      value={perfil.color_ojos || ''}
                      onChange={(e) => setPerfil({ ...perfil, color_ojos: e.target.value })}
                    />
                  </div>
                  <div className="form-group">
                    <label>Color de cabello</label>
                    <input
                      value={perfil.color_cabello || ''}
                      onChange={(e) => setPerfil({ ...perfil, color_cabello: e.target.value })}
                    />
                  </div>
                  <div className="form-group">
                    <label>Etnia</label>
                    <input
                      value={perfil.etnia || ''}
                      onChange={(e) => setPerfil({ ...perfil, etnia: e.target.value })}
                    />
                  </div>
                </div>
                <button type="submit" className="btn-primary">Guardar perfil</button>
              </form>
            </div>
          </>
        )}
      </div>
    </div>
  );
}
