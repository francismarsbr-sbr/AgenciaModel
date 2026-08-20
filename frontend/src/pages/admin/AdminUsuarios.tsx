import { useEffect, useState } from 'react';
import { FadeIn } from '../../components/PageTransition';
import { ubicacionService } from '../../services/api';
import type { CiudadEstado, Pais } from '../../services/api';
import { adminService, getApiError } from '../../services/adminApi';
import type { AdminUsuario } from '../../services/adminApi';

export default function AdminUsuarios() {
  const [items, setItems] = useState<AdminUsuario[]>([]);
  const [paises, setPaises] = useState<Pais[]>([]);
  const [ciudades, setCiudades] = useState<CiudadEstado[]>([]);
  const [search, setSearch] = useState('');
  const [form, setForm] = useState({
    nombre: '', apellido: '', email: '', password: '', rol: 'cliente',
    estatus: 'activo', pais_id: '', ciudad_estado_id: '',
  });
  const [error, setError] = useState('');
  const [msg, setMsg] = useState('');

  const load = () => adminService.usuarios.list({ search: search || undefined }).then((r) => setItems(r.data.data ?? r.data));

  useEffect(() => { load(); ubicacionService.paises().then((r) => setPaises(r.data)); }, []);

  useEffect(() => {
    if (form.pais_id) ubicacionService.ciudadesEstados(Number(form.pais_id)).then((r) => setCiudades(r.data));
    else setCiudades([]);
  }, [form.pais_id]);

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(''); setMsg('');
    try {
      await adminService.usuarios.create({
        ...form,
        pais_id: Number(form.pais_id),
        ciudad_estado_id: Number(form.ciudad_estado_id),
      });
      setMsg('Usuario registrado');
      setForm({ nombre: '', apellido: '', email: '', password: '', rol: 'cliente', estatus: 'activo', pais_id: '', ciudad_estado_id: '' });
      load();
    } catch (err) { setError(getApiError(err)); }
  };

  const toggleEstatus = async (u: AdminUsuario) => {
    const next = u.estatus === 'activo' ? 'inactivo' : 'activo';
    await adminService.usuarios.update(u.id, { estatus: next });
    load();
  };

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Usuarios</h1>
        <p className="page-subtitle">Registrar y administrar usuarios del sistema</p>
      </FadeIn>

      <div className="admin-panel" style={{ marginBottom: '2rem' }}>
        <div className="admin-panel-header"><h3>Nuevo usuario</h3></div>
        <form className="admin-form" onSubmit={submit}>
          {error && <p className="error">{error}</p>}
          {msg && <p className="success">{msg}</p>}
          <div className="admin-form-grid">
            <div className="form-group"><label>Nombre</label><input value={form.nombre} onChange={(e) => setForm({ ...form, nombre: e.target.value })} required /></div>
            <div className="form-group"><label>Apellido</label><input value={form.apellido} onChange={(e) => setForm({ ...form, apellido: e.target.value })} required /></div>
            <div className="form-group"><label>Email</label><input type="email" value={form.email} onChange={(e) => setForm({ ...form, email: e.target.value })} required /></div>
            <div className="form-group"><label>Contraseña</label><input type="password" value={form.password} onChange={(e) => setForm({ ...form, password: e.target.value })} required minLength={8} /></div>
            <div className="form-group">
              <label>Rol</label>
              <select value={form.rol} onChange={(e) => setForm({ ...form, rol: e.target.value })}>
                <option value="cliente">Cliente</option>
                <option value="modelo">Modelo</option>
                <option value="admin">Administrador</option>
              </select>
            </div>
            <div className="form-group">
              <label>País</label>
              <select value={form.pais_id} onChange={(e) => setForm({ ...form, pais_id: e.target.value, ciudad_estado_id: '' })} required>
                <option value="">Seleccionar</option>
                {paises.map((p) => <option key={p.id} value={p.id}>{p.nombre}</option>)}
              </select>
            </div>
            <div className="form-group">
              <label>Ciudad</label>
              <select value={form.ciudad_estado_id} onChange={(e) => setForm({ ...form, ciudad_estado_id: e.target.value })} required disabled={!form.pais_id}>
                <option value="">Seleccionar</option>
                {ciudades.map((c) => <option key={c.id} value={c.id}>{c.nombre}</option>)}
              </select>
            </div>
            <div className="admin-actions"><button type="submit" className="btn-primary">Registrar usuario</button></div>
          </div>
        </form>
      </div>

      <div className="admin-panel">
        <div className="admin-panel-header">
          <h3>Listado</h3>
          <input placeholder="Buscar..." value={search} onChange={(e) => setSearch(e.target.value)} onBlur={load} style={{ maxWidth: 250 }} />
        </div>
        <table className="admin-table">
          <thead><tr><th>Nombre</th><th>Email</th><th>Rol</th><th>Ubicación</th><th>Estatus</th><th>Acciones</th></tr></thead>
          <tbody>
            {items.map((u) => (
              <tr key={u.id}>
                <td>{u.nombre} {u.apellido}</td>
                <td>{u.email}</td>
                <td><span className="badge">{u.rol.nombre}</span></td>
                <td>{u.direccion?.pais?.nombre}, {u.direccion?.ciudadEstado?.nombre || u.direccion?.ciudad_estado?.nombre}</td>
                <td>{u.estatus}</td>
                <td className="admin-actions">
                  <button type="button" className="btn-sm" onClick={() => toggleEstatus(u)}>
                    {u.estatus === 'activo' ? 'Desactivar' : 'Activar'}
                  </button>
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}
