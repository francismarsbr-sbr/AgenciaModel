import { useEffect, useState } from 'react';
import { FadeIn } from '../../components/PageTransition';
import { adminService, getApiError } from '../../services/adminApi';
import type { AdminCategoria, AdminServicio } from '../../services/adminApi';

export default function AdminServicios() {
  const [items, setItems] = useState<AdminServicio[]>([]);
  const [categorias, setCategorias] = useState<AdminCategoria[]>([]);
  const [form, setForm] = useState({ descripcion: '', precio_base: '', duracion_minutos: '60', categoria_id: '', activo: true });
  const [editId, setEditId] = useState<number | null>(null);
  const [error, setError] = useState('');
  const [msg, setMsg] = useState('');

  const load = () => adminService.servicios.list().then((r) => setItems(r.data));
  useEffect(() => { load(); adminService.categorias.list().then((r) => setCategorias(r.data)); }, []);

  const reset = () => setForm({ descripcion: '', precio_base: '', duracion_minutos: '60', categoria_id: '', activo: true });

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(''); setMsg('');
    try {
      const payload = {
        descripcion: form.descripcion,
        precio_base: Number(form.precio_base),
        duracion_minutos: Number(form.duracion_minutos),
        categoria_id: form.categoria_id ? Number(form.categoria_id) : undefined,
        activo: form.activo,
      };
      if (editId) { await adminService.servicios.update(editId, payload); setMsg('Servicio actualizado'); }
      else { await adminService.servicios.create(payload); setMsg('Servicio registrado'); }
      setEditId(null); reset(); load();
    } catch (err) { setError(getApiError(err)); }
  };

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Servicios</h1>
        <p className="page-subtitle">Catálogo de servicios y precios</p>
      </FadeIn>
      <div className="admin-panel">
        <form className="admin-form" onSubmit={submit}>
          {error && <p className="error">{error}</p>}
          {msg && <p className="success">{msg}</p>}
          <div className="admin-form-grid">
            <div className="form-group"><label>Descripción</label><input value={form.descripcion} onChange={(e) => setForm({ ...form, descripcion: e.target.value })} required /></div>
            <div className="form-group"><label>Precio base (USD)</label><input type="number" step="0.01" value={form.precio_base} onChange={(e) => setForm({ ...form, precio_base: e.target.value })} required /></div>
            <div className="form-group"><label>Duración (min)</label><input type="number" value={form.duracion_minutos} onChange={(e) => setForm({ ...form, duracion_minutos: e.target.value })} required /></div>
            <div className="form-group">
              <label>Categoría</label>
              <select value={form.categoria_id} onChange={(e) => setForm({ ...form, categoria_id: e.target.value })}>
                <option value="">Sin categoría</option>
                {categorias.map((c) => <option key={c.id} value={c.id}>{c.nombre}</option>)}
              </select>
            </div>
            <div className="admin-actions">
              <button type="submit" className="btn-primary">{editId ? 'Actualizar' : 'Registrar'}</button>
            </div>
          </div>
        </form>
        <table className="admin-table">
          <thead><tr><th>ID</th><th>Descripción</th><th>Precio</th><th>Duración</th><th>Categoría</th><th>Activo</th><th>Acciones</th></tr></thead>
          <tbody>
            {items.map((s) => (
              <tr key={s.id}>
                <td>{s.id}</td><td>{s.descripcion}</td><td>${s.precio_base}</td><td>{s.duracion_minutos} min</td>
                <td>{s.categoria?.nombre || '—'}</td><td>{s.activo ? 'Sí' : 'No'}</td>
                <td className="admin-actions">
                  <button type="button" className="btn-sm" onClick={() => { setEditId(s.id); setForm({ descripcion: s.descripcion, precio_base: String(s.precio_base), duracion_minutos: String(s.duracion_minutos), categoria_id: s.categoria_id ? String(s.categoria_id) : '', activo: s.activo }); }}>Editar</button>
                  <button type="button" className="btn-danger" onClick={async () => { if (confirm('¿Eliminar?')) { try { await adminService.servicios.delete(s.id); load(); } catch (err) { setError(getApiError(err)); } } }}>Eliminar</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
