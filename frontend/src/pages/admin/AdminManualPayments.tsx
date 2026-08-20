import { useEffect, useState } from 'react';
import { FadeIn } from '../../components/PageTransition';
import { useToast } from '../../context/ToastContext';
import { adminService, getApiError } from '../../services/adminApi';
import type { ManualPaymentReport } from '../../services/api';

export default function AdminManualPayments() {
  const toast = useToast();
  const [items, setItems] = useState<ManualPaymentReport[]>([]);
  const [status, setStatus] = useState('pending');
  const [busyId, setBusyId] = useState<number | null>(null);

  const load = () =>
    adminService.manualPayments
      .list({ status: status || undefined })
      .then((r) => setItems(r.data.data ?? []));

  useEffect(() => {
    load().catch((err) => toast.error('Error', getApiError(err)));
  }, [status]);

  const approve = async (id: number) => {
    setBusyId(id);
    try {
      await adminService.manualPayments.approve(id);
      toast.success('Aprobado', 'Fondos acreditados en la wallet del usuario');
      await load();
    } catch (err) {
      toast.error('No se pudo aprobar', getApiError(err));
    } finally {
      setBusyId(null);
    }
  };

  const reject = async (id: number) => {
    const notes = window.prompt('Motivo del rechazo (obligatorio):');
    if (!notes?.trim()) return;
    setBusyId(id);
    try {
      await adminService.manualPayments.reject(id, notes.trim());
      toast.success('Rechazado', 'El reporte quedó marcado como rechazado');
      await load();
    } catch (err) {
      toast.error('No se pudo rechazar', getApiError(err));
    } finally {
      setBusyId(null);
    }
  };

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Depósitos manuales</h1>
        <p className="page-subtitle">
          Solo verificación de recargas Zelle / Pago Móvil. Los pagos entre cliente y modelo son peer-to-peer
          vía wallet y no pasan por este panel.
        </p>
      </FadeIn>

      <div className="admin-panel" style={{ marginTop: '1.5rem' }}>
        <div className="admin-panel-header">
          <h3>Cola de reportes</h3>
          <select value={status} onChange={(e) => setStatus(e.target.value)} style={{ maxWidth: 180 }}>
            <option value="pending">Pendientes</option>
            <option value="approved">Aprobados</option>
            <option value="rejected">Rechazados</option>
            <option value="">Todos</option>
          </select>
        </div>

        <table className="admin-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Usuario</th>
              <th>Método</th>
              <th>Monto</th>
              <th>Referencia</th>
              <th>Detalle</th>
              <th>Estado</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            {items.length === 0 ? (
              <tr>
                <td colSpan={8} style={{ color: 'var(--text-muted)' }}>
                  No hay reportes en este filtro.
                </td>
              </tr>
            ) : (
              items.map((r) => (
                <tr key={r.id}>
                  <td>#{r.id}</td>
                  <td>
                    {r.user
                      ? `${r.user.nombre} ${r.user.apellido}`
                      : `User #${(r as ManualPaymentReport & { user_id?: number }).user_id ?? '—'}`}
                    {r.user?.email && (
                      <div style={{ fontSize: '0.75rem', color: 'var(--text-muted)' }}>{r.user.email}</div>
                    )}
                  </td>
                  <td>{r.method === 'pago_movil' ? 'Pago Móvil' : 'Zelle'}</td>
                  <td>
                    ${r.amount} {r.currency}
                  </td>
                  <td>{r.reference_number}</td>
                  <td style={{ fontSize: '0.8rem', color: 'var(--text-secondary)' }}>
                    {r.sender_name && <div>{r.sender_name}</div>}
                    {r.sender_phone && <div>Tel: {r.sender_phone}</div>}
                    {r.sender_bank && <div>Banco: {r.sender_bank}</div>}
                    {r.notes && <div>{r.notes}</div>}
                  </td>
                  <td>
                    <span
                      className={`badge ${
                        r.status === 'approved' ? 'completada' : r.status === 'rejected' ? 'cancelada' : 'pendiente'
                      }`}
                    >
                      {r.status}
                    </span>
                  </td>
                  <td className="admin-actions">
                    {r.status === 'pending' && (
                      <>
                        <button
                          type="button"
                          className="btn-primary btn-sm"
                          disabled={busyId === r.id}
                          onClick={() => approve(r.id)}
                        >
                          Aprobar
                        </button>
                        <button
                          type="button"
                          className="btn-danger btn-sm"
                          disabled={busyId === r.id}
                          onClick={() => reject(r.id)}
                        >
                          Rechazar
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
