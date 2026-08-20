import { useEffect, useState } from 'react';
import { FadeIn } from '../../components/PageTransition';
import { adminService, getApiError } from '../../services/adminApi';
import type { AdminPais } from '../../services/adminApi';
import { useToast } from '../../context/ToastContext';

export default function AdminPaises() {
  const toast = useToast();
  const [items, setItems] = useState<AdminPais[]>([]);
  const [form, setForm] = useState({ nombre: '', codigo_iso: '', activo: true });
  const [editId, setEditId] = useState<number | null>(null);

  const load = () => adminService.paises.list().then((r) => setItems(r.data));

  useEffect(() => { load(); }, []);

  const reset = () => {
    setForm({ nombre: '', codigo_iso: '', activo: true });
    setEditId(null);
  };

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      if (editId) {
        await adminService.paises.update(editId, form);
        toast.success('País actualizado', form.nombre);
      } else {
        await adminService.paises.create(form);
        toast.success('País registrado', form.nombre);
      }
      reset();
      load();
    } catch (err) {
      toast.error('No se pudo guardar', getApiError(err));
    }
  };

  const edit = (p: AdminPais) => {
    setEditId(p.id);
    setForm({ nombre: p.nombre, codigo_iso: p.codigo_iso || '', activo: p.activo });
  };

  const remove = async (id: number) => {
    if (!confirm('¿Eliminar este país?')) return;
    try {
      await adminService.paises.delete(id);
      toast.success('País eliminado');
      load();
    } catch (err) {
      toast.error('No se pudo eliminar', getApiError(err));
    }
  };

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Países</h1>
        <p className="page-subtitle">Maestro de países del sistema</p>
      </FadeIn>

      <div className="admin-panel">
        <form className="admin-form" onSubmit={submit}>
          <div className="admin-form-grid">
            <div className="form-group">
              <label>Nombre</label>
              <input value={form.nombre} onChange={(e) => setForm({ ...form, nombre: e.target.value })} required />
            </div>
            <div className="form-group">
              <label>Código ISO</label>
              <input value={form.codigo_iso} onChange={(e) => setForm({ ...form, codigo_iso: e.target.value })} maxLength={3} />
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
            <tr><th>ID</th><th>Nombre</th><th>ISO</th><th>Ciudades</th><th>Estado</th><th>Acciones</th></tr>
          </thead>
          <tbody>
            {items.map((p) => (
              <tr key={p.id}>
                <td>{p.id}</td>
                <td>{p.nombre}</td>
                <td>{p.codigo_iso || '—'}</td>
                <td>{p.ciudades_estados_count ?? 0}</td>
                <td>{p.activo ? 'Activo' : 'Inactivo'}</td>
                <td className="admin-actions">
                  <button type="button" className="btn-sm" onClick={() => edit(p)}>Editar</button>
                  <button type="button" className="btn-danger" onClick={() => remove(p.id)}>Eliminar</button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
