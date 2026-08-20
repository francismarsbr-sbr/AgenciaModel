import { useEffect, useState } from 'react';
import { FadeIn } from '../../components/PageTransition';
import { adminService, getApiError } from '../../services/adminApi';
import type { AdminCategoria } from '../../services/adminApi';

export default function AdminCategorias() {
  const [items, setItems] = useState<AdminCategoria[]>([]);
  const [form, setForm] = useState({ nombre: '', descripcion: '' });
  const [editId, setEditId] = useState<number | null>(null);
  const [error, setError] = useState('');
  const [msg, setMsg] = useState('');

  const load = () => adminService.categorias.list().then((r) => setItems(r.data));
  useEffect(() => { load(); }, []);

  const reset = () => { setForm({ nombre: '', descripcion: '' }); setEditId(null); };

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(''); setMsg('');
    try {
      if (editId) { await adminService.categorias.update(editId, form); setMsg('Categoría actualizada'); }
      else { await adminService.categorias.create(form); setMsg('Categoría registrada'); }
      reset(); load();
    } catch (err) { setError(getApiError(err)); }
  };

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Categorías</h1>
        <p className="page-subtitle">Tipos de modelaje (Fashion, Comercial, etc.)</p>
      </FadeIn>
      <div className="admin-panel">
        <form className="admin-form" onSubmit={submit}>
          {error && <p className="error">{error}</p>}
          {msg && <p className="success">{msg}</p>}
          <div className="admin-form-grid">
            <div className="form-group"><label>Nombre</label><input value={form.nombre} onChange={(e) => setForm({ ...form, nombre: e.target.value })} required /></div>
            <div className="form-group"><label>Descripción</label><input value={form.descripcion} onChange={(e) => setForm({ ...form, descripcion: e.target.value })} /></div>
            <div className="admin-actions">
              <button type="submit" className="btn-primary">{editId ? 'Actualizar' : 'Registrar'}</button>
              {editId && <button type="button" className="btn-outline" onClick={reset}>Cancelar</button>}
            </div>
          </div>
        </form>
        <table className="admin-table">
          <thead><tr><th>ID</th><th>Nombre</th><th>Descripción</th><th>Perfiles</th><th>Servicios</th><th>Acciones</th></tr></thead>
          <tbody>
            {items.map((c) => (
              <tr key={c.id}>
                <td>{c.id}</td><td>{c.nombre}</td><td>{c.descripcion || '—'}</td>
                <td>{c.perfiles_count ?? 0}</td><td>{c.servicios_count ?? 0}</td>
                <td className="admin-actions">
                  <button type="button" className="btn-sm" onClick={() => { setEditId(c.id); setForm({ nombre: c.nombre, descripcion: c.descripcion || '' }); }}>Editar</button>
                  <button type="button" className="btn-danger" onClick={async () => { if (confirm('¿Eliminar?')) { try { await adminService.categorias.delete(c.id); load(); } catch (err) { setError(getApiError(err)); } } }}>Eliminar</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
