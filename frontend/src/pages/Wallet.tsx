import { useEffect, useMemo, useState } from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
import { FadeIn } from '../components/PageTransition';
import { walletService } from '../services/api';
import type {
  ManualPaymentReport,
  Wallet,
  WalletGatewaysResponse,
  WalletTransaction,
} from '../services/api';

type Tab = 'recargar' | 'manual' | 'movimientos';

const GATEWAY_LABELS: Record<string, string> = {
  stripe: 'Stripe (tarjeta)',
  paypal: 'PayPal',
  crypto: 'Cripto (USDT)',
  zelle: 'Zelle',
  pago_movil: 'Pago Móvil (VE)',
};

export default function WalletPage() {
  const { user, loading } = useAuth();
  const toast = useToast();
  const [tab, setTab] = useState<Tab>('recargar');
  const [wallet, setWallet] = useState<Wallet | null>(null);
  const [gatewaysInfo, setGatewaysInfo] = useState<WalletGatewaysResponse | null>(null);
  const [transactions, setTransactions] = useState<WalletTransaction[]>([]);
  const [reports, setReports] = useState<ManualPaymentReport[]>([]);
  const [busy, setBusy] = useState(false);

  const [depositGateway, setDepositGateway] = useState('stripe');
  const [depositAmount, setDepositAmount] = useState('50');
  const [checkoutHint, setCheckoutHint] = useState<string | null>(null);

  const [manual, setManual] = useState({
    method: 'zelle' as 'zelle' | 'pago_movil',
    amount: '50',
    reference_number: '',
    sender_name: '',
    sender_phone: '',
    sender_bank: '',
    notes: '',
  });
  const [proof, setProof] = useState<File | null>(null);

  const load = async () => {
    const [w, g, h, r] = await Promise.all([
      walletService.get(),
      walletService.gateways(),
      walletService.historial(),
      walletService.myManualReports(),
    ]);
    setWallet(w.data);
    setGatewaysInfo(g.data);
    setTransactions(h.data.data ?? []);
    setReports(r.data.data ?? []);
  };

  useEffect(() => {
    if (user) {
      load().catch(() => toast.error('Error', 'No se pudo cargar la wallet'));
    }
  }, [user]);

  const enabledGateways = useMemo(
    () => (gatewaysInfo?.gateways ?? []).filter((g) => g.enabled),
    [gatewaysInfo]
  );

  useEffect(() => {
    if (enabledGateways.length && !enabledGateways.some((g) => g.name === depositGateway)) {
      setDepositGateway(enabledGateways[0].name);
    }
  }, [enabledGateways, depositGateway]);

  const initiateDeposit = async (e: React.FormEvent) => {
    e.preventDefault();
    const amount = Number(depositAmount);
    if (!amount || amount < 1) {
      toast.warning('Monto inválido', 'Ingresa un monto mayor a 0');
      return;
    }

    if (depositGateway === 'zelle' || depositGateway === 'pago_movil') {
      setManual((m) => ({ ...m, method: depositGateway, amount: depositAmount }));
      setTab('manual');
      toast.info(
        'Pago manual',
        'Completa el reporte con tu número de referencia para que un admin verifique el depósito.'
      );
      return;
    }

    setBusy(true);
    setCheckoutHint(null);
    try {
      const { data } = await walletService.initiateDeposit({
        gateway: depositGateway,
        amount,
        asset: depositGateway === 'crypto' ? 'USDT' : undefined,
      });
      const instructions = data.checkout?.payload?.instructions;
      setCheckoutHint(
        instructions ||
          `Depósito pendiente (${data.checkout?.reference_id}). Se acreditará al confirmar el webhook.`
      );
      toast.success('Depósito iniciado', 'Quedó registrado como pendiente hasta confirmación de la pasarela.');
      await load();
      setTab('movimientos');
    } catch (err) {
      const msg = (err as { response?: { data?: { message?: string } } })?.response?.data?.message;
      toast.error('No se pudo iniciar', msg || 'Revisa la pasarela o el monto');
    } finally {
      setBusy(false);
    }
  };

  const submitManual = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!manual.reference_number.trim()) {
      toast.warning('Falta referencia', 'Indica el número de confirmación del pago');
      return;
    }

    const form = new FormData();
    form.append('method', manual.method);
    form.append('amount', manual.amount);
    form.append('reference_number', manual.reference_number.trim());
    if (manual.sender_name) form.append('sender_name', manual.sender_name);
    if (manual.sender_phone) form.append('sender_phone', manual.sender_phone);
    if (manual.sender_bank) form.append('sender_bank', manual.sender_bank);
    if (manual.notes) form.append('notes', manual.notes);
    if (proof) form.append('proof', proof);

    setBusy(true);
    try {
      await walletService.reportManual(form);
      toast.success(
        'Reporte enviado',
        'Un administrador verificará el depósito. Esto no afecta pagos entre cliente y modelo.'
      );
      setManual({
        method: manual.method,
        amount: '50',
        reference_number: '',
        sender_name: '',
        sender_phone: '',
        sender_bank: '',
        notes: '',
      });
      setProof(null);
      await load();
      setTab('movimientos');
    } catch (err) {
      const msg = (err as { response?: { data?: { message?: string } } })?.response?.data?.message;
      toast.error('No se pudo reportar', msg || 'Revisa los datos');
    } finally {
      setBusy(false);
    }
  };

  if (loading) return <p style={{ color: 'var(--text-secondary)' }}>Cargando...</p>;

  if (!user) {
    return (
      <div className="form-card">
        <p>Debes <Link to="/login">iniciar sesión</Link> para ver tu wallet.</p>
      </div>
    );
  }

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Mi wallet</h1>
        <p className="page-subtitle">
          Recarga saldo para pagar reservas. Los pagos cliente → modelo son automáticos; el admin solo verifica
          depósitos Zelle / Pago Móvil.
        </p>
      </FadeIn>

      {wallet && (
        <div className="grid" style={{ marginTop: '1.5rem', gridTemplateColumns: 'repeat(auto-fit, minmax(180px, 1fr))' }}>
          <div className="card">
            <h3>USD disponible</h3>
            <p style={{ fontSize: '1.75rem', margin: 0 }}>
              ${(Number(wallet.balance) - Number(wallet.balance_held || 0)).toFixed(2)}
            </p>
            {Number(wallet.balance_held) > 0 && (
              <p style={{ fontSize: '0.8rem', color: 'var(--text-muted)' }}>
                Retenido: ${Number(wallet.balance_held).toFixed(2)}
              </p>
            )}
          </div>
          <div className="card">
            <h3>USDT</h3>
            <p style={{ fontSize: '1.75rem', margin: 0 }}>
              {Number(wallet.balance_usdt ?? wallet.binance_crypto).toFixed(2)}
            </p>
          </div>
        </div>
      )}

      <div style={{ display: 'flex', gap: '0.5rem', marginTop: '2rem', flexWrap: 'wrap' }}>
        {(
          [
            ['recargar', 'Recargar'],
            ['manual', 'Reportar Zelle / Pago Móvil'],
            ['movimientos', 'Movimientos'],
          ] as const
        ).map(([id, label]) => (
          <button
            key={id}
            type="button"
            className={tab === id ? 'btn-primary' : 'btn-outline'}
            onClick={() => setTab(id)}
          >
            {label}
          </button>
        ))}
      </div>

      {tab === 'recargar' && (
        <div className="card" style={{ marginTop: '1.5rem', maxWidth: 560 }}>
          <h3>Iniciar recarga</h3>
          <form onSubmit={initiateDeposit}>
            <div className="form-group">
              <label>Pasarela</label>
              <select value={depositGateway} onChange={(e) => setDepositGateway(e.target.value)}>
                {enabledGateways.map((g) => (
                  <option key={g.name} value={g.name}>
                    {GATEWAY_LABELS[g.name] || g.name}
                  </option>
                ))}
              </select>
            </div>
            <div className="form-group">
              <label>Monto (USD)</label>
              <input
                type="number"
                min="1"
                step="0.01"
                value={depositAmount}
                onChange={(e) => setDepositAmount(e.target.value)}
              />
            </div>
            <button type="submit" className="btn-primary" disabled={busy || !enabledGateways.length}>
              {busy ? 'Procesando...' : 'Continuar'}
            </button>
          </form>
          {checkoutHint && (
            <p style={{ marginTop: '1rem', fontSize: '0.85rem', color: 'var(--text-secondary)' }}>
              {checkoutHint}
            </p>
          )}
          {gatewaysInfo && (depositGateway === 'zelle' || enabledGateways.some((g) => g.name === 'zelle')) && (
            <p style={{ marginTop: '1rem', fontSize: '0.8rem', color: 'var(--text-muted)' }}>
              Zelle: {gatewaysInfo.zelle.destination_name} · {gatewaysInfo.zelle.destination_email || 'configura ZELLE_DESTINATION_EMAIL'}
            </p>
          )}
        </div>
      )}

      {tab === 'manual' && (
        <div className="card" style={{ marginTop: '1.5rem', maxWidth: 640 }}>
          <h3>Reportar pago manual</h3>
          <p style={{ fontSize: '0.85rem', color: 'var(--text-secondary)' }}>
            Tras transferir, reporta la referencia. Un admin solo valida el depósito a tu wallet — no interviene
            cuando pagues una reserva a una modelo.
          </p>

          {gatewaysInfo && manual.method === 'pago_movil' && (
            <div style={{ margin: '1rem 0', padding: '1rem', background: 'var(--bg-secondary)', borderRadius: 'var(--radius-sm)' }}>
              <p style={{ margin: 0, fontSize: '0.85rem' }}>
                <strong>Datos agencia (Pago Móvil):</strong><br />
                Banco: {gatewaysInfo.pago_movil.bank || '—'}<br />
                Teléfono: {gatewaysInfo.pago_movil.phone || '—'}<br />
                Cédula/RIF: {gatewaysInfo.pago_movil.id_number || '—'}<br />
                Titular: {gatewaysInfo.pago_movil.account_holder || '—'}
              </p>
            </div>
          )}

          {gatewaysInfo && manual.method === 'zelle' && (
            <div style={{ margin: '1rem 0', padding: '1rem', background: 'var(--bg-secondary)', borderRadius: 'var(--radius-sm)' }}>
              <p style={{ margin: 0, fontSize: '0.85rem' }}>
                <strong>Zelle:</strong> {gatewaysInfo.zelle.destination_name}<br />
                Email: {gatewaysInfo.zelle.destination_email || '—'}
              </p>
            </div>
          )}

          <form onSubmit={submitManual}>
            <div className="grid" style={{ gridTemplateColumns: '1fr 1fr' }}>
              <div className="form-group">
                <label>Método</label>
                <select
                  value={manual.method}
                  onChange={(e) =>
                    setManual({ ...manual, method: e.target.value as 'zelle' | 'pago_movil' })
                  }
                >
                  <option value="zelle">Zelle</option>
                  <option value="pago_movil">Pago Móvil</option>
                </select>
              </div>
              <div className="form-group">
                <label>Monto acreditado (USD)</label>
                <input
                  type="number"
                  min="1"
                  step="0.01"
                  value={manual.amount}
                  onChange={(e) => setManual({ ...manual, amount: e.target.value })}
                />
              </div>
              <div className="form-group">
                <label>Nº de referencia / confirmación</label>
                <input
                  required
                  value={manual.reference_number}
                  onChange={(e) => setManual({ ...manual, reference_number: e.target.value })}
                  placeholder="Ej. 123456789"
                />
              </div>
              <div className="form-group">
                <label>Nombre del remitente</label>
                <input
                  value={manual.sender_name}
                  onChange={(e) => setManual({ ...manual, sender_name: e.target.value })}
                />
              </div>
              {manual.method === 'pago_movil' && (
                <>
                  <div className="form-group">
                    <label>Teléfono origen</label>
                    <input
                      required
                      value={manual.sender_phone}
                      onChange={(e) => setManual({ ...manual, sender_phone: e.target.value })}
                    />
                  </div>
                  <div className="form-group">
                    <label>Banco origen</label>
                    <input
                      required
                      value={manual.sender_bank}
                      onChange={(e) => setManual({ ...manual, sender_bank: e.target.value })}
                    />
                  </div>
                </>
              )}
              <div className="form-group" style={{ gridColumn: '1 / -1' }}>
                <label>Notas (opcional)</label>
                <input
                  value={manual.notes}
                  onChange={(e) => setManual({ ...manual, notes: e.target.value })}
                />
              </div>
              <div className="form-group" style={{ gridColumn: '1 / -1' }}>
                <label>Comprobante (jpg/png/pdf)</label>
                <input
                  type="file"
                  accept=".jpg,.jpeg,.png,.pdf,.webp"
                  onChange={(e) => setProof(e.target.files?.[0] ?? null)}
                />
              </div>
            </div>
            <button type="submit" className="btn-primary" disabled={busy}>
              {busy ? 'Enviando...' : 'Enviar reporte'}
            </button>
          </form>

          {reports.length > 0 && (
            <div style={{ marginTop: '2rem' }}>
              <h3>Mis reportes</h3>
              {reports.map((r) => (
                <p key={r.id} style={{ fontSize: '0.85rem', color: 'var(--text-secondary)' }}>
                  #{r.id} · {r.method} · ${r.amount} · ref {r.reference_number} ·{' '}
                  <span className={`badge ${r.status === 'approved' ? 'completada' : r.status === 'rejected' ? 'cancelada' : 'pendiente'}`}>
                    {r.status}
                  </span>
                </p>
              ))}
            </div>
          )}
        </div>
      )}

      {tab === 'movimientos' && (
        <div className="card" style={{ marginTop: '1.5rem' }}>
          <h3>Ledger</h3>
          {transactions.length === 0 ? (
            <p style={{ color: 'var(--text-secondary)' }}>Aún no hay movimientos.</p>
          ) : (
            <table className="admin-table">
              <thead>
                <tr>
                  <th>Fecha</th>
                  <th>Tipo</th>
                  <th>Monto</th>
                  <th>Pasarela</th>
                  <th>Estado</th>
                  <th>Detalle</th>
                </tr>
              </thead>
              <tbody>
                {transactions.map((t) => (
                  <tr key={t.id}>
                    <td>{new Date(t.created_at).toLocaleString('es-MX')}</td>
                    <td>{t.type}</td>
                    <td>
                      {t.amount} {t.currency}
                    </td>
                    <td>{t.gateway || '—'}</td>
                    <td>
                      <span className={`badge ${t.status === 'completed' ? 'completada' : t.status === 'failed' ? 'cancelada' : 'pendiente'}`}>
                        {t.status}
                      </span>
                    </td>
                    <td>{t.description || t.reference_id || '—'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          )}
        </div>
      )}
    </div>
  );
}
