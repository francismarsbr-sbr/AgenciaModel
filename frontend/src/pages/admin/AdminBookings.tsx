import { useEffect, useState } from 'react';
import { FadeIn } from '../../components/PageTransition';
import { useToast } from '../../context/ToastContext';
import api from '../../services/api';
import type { Booking } from '../../services/api';
import { getApiError } from '../../services/adminApi';

export default function AdminBookings() {
  const toast = useToast();
  const [items, setItems] = useState<Booking[]>([]);
  const [status, setStatus] = useState('disputed');
  const [busyId, setBusyId] = useState<number | null>(null);

  const load = () =>
    api
      .get<{ data: Booking[] }>('/admin/bookings', { params: { status: status || undefined } })
      .then((r) => setItems(r.data.data ?? []));

  useEffect(() => {
    load().catch((err) => toast.error('Error', getApiError(err)));
  }, [status]);

  const resolve = async (id: number, resolution: 'refund_client' | 'release_model') => {
    const notes = window.prompt(
      resolution === 'refund_client'
        ? 'Notas (reembolso al cliente):'
        : 'Notas (liberar a la modelo):'
    );
    setBusyId(id);
    try {
      await api.post(`/admin/bookings/${id}/resolve`, { resolution, notes: notes || undefined });
      toast.success(
        'Disputa resuelta',
        resolution === 'refund_client' ? 'Fondos al cliente' : 'Fondos a la modelo'
      );
      await load();
    } catch (err) {
      toast.error('No se pudo resolver', getApiError(err));
    } finally {
      setBusyId(null);
    }
  };

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Disputas de escrow</h1>
        <p className="page-subtitle">
          Intervención solo cuando hay disputa. Los pagos normales cliente ↔ modelo se liquidan con OTP sin admin.
        </p>
      </FadeIn>

      <div className="admin-panel" style={{ marginTop: '1.5rem' }}>
        <div className="admin-panel-header">
          <h3>Bookings</h3>
          <select value={status} onChange={(e) => setStatus(e.target.value)} style={{ maxWidth: 200 }}>
            <option value="disputed">En disputa</option>
            <option value="completed">Completados</option>
            <option value="cancelled">Cancelados</option>
            <option value="">Todos</option>
          </select>
        </div>

        <table className="admin-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Cliente</th>
              <th>Modelo</th>
              <th>Monto</th>
              <th>Estado</th>
              <th>Motivo</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {items.length === 0 ? (
              <tr>
                <td colSpan={7} style={{ color: 'var(--text-muted)' }}>
                  Sin registros.
                </td>
              </tr>
            ) : (
              items.map((b) => (
                <tr key={b.id}>
                  <td>#{b.id}</td>
                  <td>
                    {b.client ? `${b.client.nombre} ${b.client.apellido}` : b.client_id}
                  </td>
                  <td>
                    {b.model ? `${b.model.nombre} ${b.model.apellido}` : b.model_id}
                  </td>
                  <td>
                    ${b.amount} {b.currency}
                  </td>
                  <td>
                    <span className={`badge ${b.status}`}>{b.status}</span>
                  </td>
                  <td style={{ fontSize: '0.8rem', color: 'var(--text-secondary)' }}>
                    {b.dispute_reason || '—'}
                  </td>
                  <td className="admin-actions">
                    {b.status === 'disputed' && (
                      <>
                        <button
                          type="button"
                          className="btn-primary btn-sm"
                          disabled={busyId === b.id}
                          onClick={() => resolve(b.id, 'refund_client')}
                        >
                          Favor cliente
                        </button>
                        <button
                          type="button"
                          className="btn-outline btn-sm"
                          disabled={busyId === b.id}
                          onClick={() => resolve(b.id, 'release_model')}
                        >
                          Favor modelo
                        </button>
                      </>
                    )}
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
