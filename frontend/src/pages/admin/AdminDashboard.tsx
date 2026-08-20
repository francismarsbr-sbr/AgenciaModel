import { useEffect, useState } from 'react';
import { FadeIn } from '../../components/PageTransition';
import { adminService } from '../../services/adminApi';
import type { AdminStats } from '../../services/adminApi';

export default function AdminDashboard() {
  const [stats, setStats] = useState<AdminStats | null>(null);

  useEffect(() => {
    adminService.stats().then((r) => setStats(r.data));
  }, []);

  if (!stats) return <p style={{ color: 'var(--text-secondary)' }}>Cargando estadísticas...</p>;

  const items = [
    { label: 'Usuarios', value: stats.usuarios },
    { label: 'Modelos', value: stats.modelos },
    { label: 'Clientes', value: stats.clientes },
    { label: 'Reservas', value: stats.reservas },
    { label: 'Pendientes', value: stats.reservas_pendientes },
    { label: 'Países', value: stats.paises },
    { label: 'Ciudades', value: stats.ciudades },
  ];

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Panel de Administración</h1>
        <p className="page-subtitle">
          Maestros y usuarios del sistema. Los depósitos Zelle/Pago Móvil se aprueban en su sección; los pagos
          cliente ↔ modelo no requieren intervención administrativa.
        </p>
      </FadeIn>
      <div className="stats-grid">
        {items.map((item, i) => (
          <FadeIn key={item.label} delay={i * 0.05}>
            <div className="stat-card">
              <div className="value">{item.value}</div>
              <div className="label">{item.label}</div>
            </div>
          </FadeIn>
        ))}
      </div>
    </div>
  );
}
