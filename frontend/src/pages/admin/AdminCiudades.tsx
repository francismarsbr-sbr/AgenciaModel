import { useEffect, useState } from 'react';
import { FadeIn } from '../../components/PageTransition';
import { adminService, getApiError } from '../../services/adminApi';
import type { AdminCiudad, AdminPais } from '../../services/adminApi';

export default function AdminCiudades() {
  const [items, setItems] = useState<AdminCiudad[]>([]);
  const [paises, setPaises] = useState<AdminPais[]>([]);
  const [filterPais, setFilterPais] = useState('');
  const [form, setForm] = useState({ pais_id: '', nombre: '', activo: true });
  const [editId, setEditId] = useState<number | null>(null);
  const [error, setError] = useState('');
  const [msg, setMsg] = useState('');

  const load = () => {
    adminService.ciudades.list(filterPais ? Number(filterPais) : undefined).then((r) => setItems(r.data));
  };

  useEffect(() => {
    adminService.paises.list().then((r) => setPaises(r.data));
  }, []);

  useEffect(() => { load(); }, [filterPais]);

  const reset = () => {
    setForm({ pais_id: filterPais || '', nombre: '', activo: true });
    setEditId(null);
  };

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError('');
    setMsg('');
    try {
      const payload = { ...form, pais_id: Number(form.pais_id), activo: form.activo };
      if (editId) {
        await adminService.ciudades.update(editId, payload);
        setMsg('Ciudad actualizada');
      } else {
        await adminService.ciudades.create(payload);
        setMsg('Ciudad registrada');
      }
      reset();
      load();
    } catch (err) {
      setError(getApiError(err));
    }
  };

  const edit = (c: AdminCiudad) => {
    setEditId(c.id);
    setForm({ pais_id: String(c.pais_id), nombre: c.nombre, activo: c.activo });
  };

  const remove = async (id: number) => {
    if (!confirm('¿Eliminar esta ciudad?')) return;
    try {
      await adminService.ciudades.delete(id);
      setMsg('Ciudad eliminada');
      load();
    } catch (err) {
      setError(getApiError(err));
    }
  };

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Ciudades / Estados</h1>
        <p className="page-subtitle">Maestro de ciudades vinculadas a países</p>
      </FadeIn>

      <div className="admin-panel">
        <div className="admin-form" style={{ paddingBottom: 0 }}>
          <div className="form-group" style={{ maxWidth: 300 }}>
            <label>Filtrar por país</label>
            <select value={filterPais} onChange={(e) => setFilterPais(e.target.value)}>
              <option value="">Todos los países</option>
              {paises.map((p) => <option key={p.id} value={p.id}>{p.nombre}</option>)}
            </select>
          </div>
        </div>
        <form className="admin-form" onSubmit={submit}>
          {error && <p className="error">{error}</p>}
          {msg && <p className="success">{msg}</p>}
          <div className="admin-form-grid">
            <div className="form-group">
              <label>País</label>
              <select value={form.pais_id} onChange={(e) => setForm({ ...form, pais_id: e.target.value })} required>
                <option value="">Seleccionar</option>
                {paises.map((p) => <option key={p.id} value={p.id}>{p.nombre}</option>)}
              </select>
            </div>
            <div className="form-group">
              <label>Ciudad / Estado</label>
              <input value={form.nombre} onChange={(e) => setForm({ ...form, nombre: e.target.value })} required />
            </div>
            <div className="form-group">
              <label>Activo</label>
              <select value={form.activo ? '1' : '0'} onChange={(e) => setForm({ ...form, activo: e.target.value === '1' })}>
                <option value="1">Sí</option>
                <option value="0">No</option>
              </select>
            </div>
            <div className="admin-actions">
              <button type="submit" className="btn-primary">{editId ? 'Actualizar' : 'Registrar'}</button>
              {editId && <button type="button" className="btn-outline" onClick={reset}>Cancelar</button>}
            </div>
          </div>
        </form>
        <table className="admin-table">
          <thead>
            <tr><th>ID</th><th>País</th><th>Ciudad</th><th>Estado</th><th>Acciones</th></tr>
          </thead>
          <tbody>
            {items.map((c) => (
              <tr key={c.id}>
                <td>{c.id}</td>
                <td>{c.pais?.nombre}</td>
                <td>{c.nombre}</td>
                <td>{c.activo ? 'Activo' : 'Inactivo'}</td>
                <td className="admin-actions">
                  <button type="button" className="btn-sm" onClick={() => edit(c)}>Editar</button>
                  <button type="button" className="btn-danger" onClick={() => remove(c.id)}>Eliminar</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
