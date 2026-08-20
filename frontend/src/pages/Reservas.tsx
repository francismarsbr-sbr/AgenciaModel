import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { bookingService, reservaService } from '../services/api';
import type { Booking, Reserva } from '../services/api';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
import { FadeIn } from '../components/PageTransition';

export default function Reservas() {
  const [reservas, setReservas] = useState<Reserva[]>([]);
  const [busyId, setBusyId] = useState<number | null>(null);
  const [otpInputs, setOtpInputs] = useState<Record<number, string>>({});
  const { user } = useAuth();
  const toast = useToast();

  const load = () => {
    reservaService.list().then((r) => setReservas(r.data.data ?? r.data));
  };

  useEffect(() => {
    load();
  }, []);

  const run = async (id: number, fn: () => Promise<void>, okTitle: string, okMsg: string) => {
    setBusyId(id);
    try {
      await fn();
      toast.success(okTitle, okMsg);
      load();
    } catch (err) {
      const msg = (err as { response?: { data?: { message?: string } } })?.response?.data?.message;
      toast.error('No se pudo completar', msg || 'Intenta de nuevo');
    } finally {
      setBusyId(null);
    }
  };

  if (!user) {
    return (
      <div className="form-card">
        <p>
          Debes <Link to="/login">iniciar sesión</Link> para ver tus reservas.
        </p>
      </div>
    );
  }

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Mis reservas</h1>
        <p className="page-subtitle">
          Flujo escrow: el cliente retienen fondos → la modelo acepta → en la cita se valida el OTP → se libera el
          pago (menos comisión).
        </p>
      </FadeIn>

      {reservas.length === 0 ? (
        <p style={{ color: 'var(--text-secondary)' }}>
          No tienes reservas aún. <Link to="/modelos">Explorar modelos</Link>
        </p>
      ) : (
        <div className="grid">
          {reservas.map((r) => {
            const b = r.booking as Booking | null | undefined;
            const puedeFondear =
              user.rol.slug === 'cliente' &&
              r.estatus === 'confirmada' &&
              !b &&
              r.estatus_pago !== 'en_escrow' &&
              r.estatus_pago !== 'pagado';

            return (
              <div key={r.id} className="card">
                <div style={{ display: 'flex', gap: '0.5rem', flexWrap: 'wrap', marginBottom: '0.75rem' }}>
                  <span className={`badge ${r.estatus}`}>{r.estatus}</span>
                  <span
                    className={`badge ${
                      r.estatus_pago === 'pagado'
                        ? 'completada'
                        : r.estatus_pago === 'en_escrow'
                          ? 'confirmada'
                          : 'pendiente'
                    }`}
                  >
                    pago: {r.estatus_pago || 'pendiente'}
                  </span>
                  {b && <span className={`badge ${b.status}`}>{b.status}</span>}
                </div>

                <h3>{r.servicio?.descripcion}</h3>
                <p>
                  <strong>Modelo:</strong> {r.modelo?.nombre} {r.modelo?.apellido}
                </p>
                <p>
                  <strong>Cliente:</strong> {r.cliente?.nombre} {r.cliente?.apellido}
                </p>
                <p>
                  <strong>Fecha:</strong> {new Date(r.programado_en).toLocaleString('es-MX')}
                </p>
                <p>
                  <strong>Total:</strong> ${r.precio_total}
                </p>

                {user.rol.slug === 'cliente' && b?.verification_code && ['accepted', 'in_progress'].includes(b.status) && (
                  <div
                    style={{
                      marginTop: '1rem',
                      padding: '1rem',
                      background: 'var(--bg-secondary)',
                      borderRadius: 'var(--radius-sm)',
                    }}
                  >
                    <p style={{ margin: 0, fontSize: '0.85rem', color: 'var(--text-secondary)' }}>
                      Código para la cita (muéstralo solo a la modelo al llegar):
                    </p>
                    <p style={{ fontSize: '2rem', letterSpacing: '0.35em', margin: '0.5rem 0 0', fontWeight: 600 }}>
                      {b.verification_code}
                    </p>
                  </div>
                )}

                {user.rol.slug === 'modelo' && r.estatus === 'pendiente' && (
                  <div style={{ marginTop: '1rem', display: 'flex', gap: '0.5rem' }}>
                    <button
                      className="btn-primary"
                      disabled={busyId === r.id}
                      onClick={() =>
                        run(r.id, () => reservaService.updateStatus(r.id, 'confirmada').then(() => {}), 'Confirmada', 'El cliente ya puede fondear el escrow')
                      }
                    >
                      Confirmar disponibilidad
                    </button>
                    <button
                      className="btn-link"
                      disabled={busyId === r.id}
                      onClick={() =>
                        run(r.id, () => reservaService.updateStatus(r.id, 'cancelada').then(() => {}), 'Cancelada', 'Reserva cancelada')
                      }
                    >
                      Rechazar
                    </button>
                  </div>
                )}

                {puedeFondear && (
                  <div style={{ marginTop: '1.25rem' }}>
                    <p style={{ fontSize: '0.85rem', color: 'var(--text-secondary)', marginBottom: '0.75rem' }}>
                      Retén el pago en escrow. El dinero no va a la modelo hasta validar la cita.
                    </p>
                      <button
                        className="btn-primary"
                        disabled={busyId === r.id}
                        onClick={() =>
                          run(
                            r.id,
                            () => bookingService.fundFromReserva(r.id, 'USD').then(() => {}),
                            'Escrow activo',
                            'Fondos retenidos. Esperando aceptación de la modelo.'
                          )
                        }
                      >
                        {busyId === r.id ? 'Procesando...' : 'Retener en escrow (USD)'}
                      </button>
                    <p style={{ fontSize: '0.8rem', color: 'var(--text-muted)', marginTop: '0.75rem' }}>
                      Sin saldo? <Link to="/wallet">Recarga tu wallet</Link>
                    </p>
                  </div>
                )}

                {user.rol.slug === 'modelo' && b?.status === 'requested' && (
                  <div style={{ marginTop: '1rem', display: 'flex', gap: '0.5rem', flexWrap: 'wrap' }}>
                    <button
                      className="btn-primary"
                      disabled={busyId === b.id}
                      onClick={() =>
                        run(
                          b.id,
                          () => bookingService.accept(b.id).then(() => {}),
                          'Booking aceptado',
                          'Pide el código OTP al cliente en la cita'
                        )
                      }
                    >
                      Aceptar y generar OTP
                    </button>
                    <button
                      className="btn-link"
                      disabled={busyId === b.id}
                      onClick={() =>
                        run(
                          b.id,
                          () => bookingService.cancel(b.id, 'Rechazado por la modelo').then(() => {}),
                          'Rechazado',
                          'Fondos devueltos al cliente'
                        )
                      }
                    >
                      Rechazar (reembolsar)
                    </button>
                  </div>
                )}

                {user.rol.slug === 'modelo' && b && ['accepted', 'in_progress'].includes(b.status) && (
                  <div style={{ marginTop: '1.25rem' }}>
                    <p style={{ fontSize: '0.85rem', color: 'var(--text-secondary)' }}>
                      Al llegar, ingresa el código que te muestra el cliente:
                    </p>
                    <div style={{ display: 'flex', gap: '0.5rem', flexWrap: 'wrap', marginTop: '0.5rem' }}>
                      <input
                        style={{ maxWidth: 140 }}
                        placeholder="OTP"
                        value={otpInputs[b.id] || ''}
                        onChange={(e) => setOtpInputs({ ...otpInputs, [b.id]: e.target.value })}
                        maxLength={6}
                      />
                      <button
                        className="btn-primary"
                        disabled={busyId === b.id}
                        onClick={() =>
                          run(
                            b.id,
                            () => bookingService.verify(b.id, otpInputs[b.id] || '').then(() => {}),
                            'Servicio completado',
                            'Fondos liberados a tu wallet (neto comisión)'
                          )
                        }
                      >
                        Validar y cobrar
                      </button>
                    </div>
                    {b.status === 'accepted' && (
                      <button
                        type="button"
                        className="btn-outline"
                        style={{ marginTop: '0.75rem' }}
                        disabled={busyId === b.id}
                        onClick={() =>
                          run(b.id, () => bookingService.inProgress(b.id).then(() => {}), 'En progreso', 'Servicio iniciado')
                        }
                      >
                        Marcar en progreso
                      </button>
                    )}
                  </div>
                )}

                {b && ['accepted', 'in_progress'].includes(b.status) && (
                  <div style={{ marginTop: '1rem' }}>
                    <button
                      type="button"
                      className="btn-link"
                      disabled={busyId === b.id}
                      onClick={() => {
                        const reason = window.prompt('Motivo de la disputa / inasistencia:');
                        if (!reason?.trim()) return;
                        run(
                          b.id,
                          () => bookingService.dispute(b.id, reason.trim()).then(() => {}),
                          'Disputa abierta',
                          'Un admin resolverá la retención'
                        );
                      }}
                    >
                      Reportar disputa / inasistencia
                    </button>
                  </div>
                )}

                {user.rol.slug === 'cliente' && b?.status === 'requested' && (
                  <button
                    type="button"
                    className="btn-link"
                    style={{ marginTop: '1rem' }}
                    disabled={busyId === b.id}
                    onClick={() =>
                      run(
                        b.id,
                        () => bookingService.cancel(b.id, 'Cancelado por el cliente').then(() => {}),
                        'Cancelado',
                        'Fondos liberados a tu wallet'
                      )
                    }
                  >
                    Cancelar escrow
                  </button>
                )}

                {b?.status === 'completed' && (
                  <p style={{ color: 'var(--success)', marginTop: '1rem' }}>
                    Completado
                    {b.model_payout_amount
                      ? ` · modelo recibió $${b.model_payout_amount}`
                      : ''}
                    {b.agency_fee_amount && Number(b.agency_fee_amount) > 0
                      ? ` · comisión $${b.agency_fee_amount}`
                      : ''}
                  </p>
                )}
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
}
