import { useEffect, useState } from 'react';
import { Link } from 'react-router-dom';
import { catalogService, modeloService } from '../services/api';
import { FadeIn, StaggerGrid, StaggerItem } from '../components/PageTransition';
import type { Categoria, User } from '../services/api';
import { useAuth } from '../context/AuthContext';

export default function Modelos() {
  const { user } = useAuth();
  const [modelos, setModelos] = useState<User[]>([]);
  const [categorias, setCategorias] = useState<Categoria[]>([]);
  const [categoriaId, setCategoriaId] = useState('');
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    catalogService.categorias().then((r) => setCategorias(r.data));
  }, []);

  useEffect(() => {
    setLoading(true);
    const params = categoriaId ? { categoria_id: categoriaId } : undefined;
    modeloService
      .list(params)
      .then((r) => {
        const list: User[] = r.data.data ?? r.data;
        const filtrados = user?.rol.slug === 'modelo'
          ? list.filter((m) => m.id !== user.id)
          : list;
        setModelos(filtrados);
      })
      .finally(() => setLoading(false));
  }, [categoriaId, user]);

  return (
    <div>
      <FadeIn>
        <h1 className="page-title">Catálogo de modelos</h1>
        <p className="page-subtitle">Descubre talento profesional por categoría y ubicación</p>
      </FadeIn>
      <div className="form-group" style={{ maxWidth: 300, marginBottom: '2rem' }}>
        <label>Filtrar por categoría</label>
        <select value={categoriaId} onChange={(e) => setCategoriaId(e.target.value)}>
          <option value="">Todas</option>
          {categorias.map((c) => (
            <option key={c.id} value={c.id}>{c.nombre}</option>
          ))}
        </select>
      </div>

      {loading ? (
        <p style={{ color: 'var(--text-secondary)' }}>Cargando...</p>
      ) : modelos.length === 0 ? (
        <p style={{ color: 'var(--text-secondary)' }}>No hay modelos disponibles.</p>
      ) : (
        <StaggerGrid>
          {modelos.map((m) => (
            <StaggerItem key={m.id}>
              <Link to={`/modelos/${m.id}`} className="card" style={{ textDecoration: 'none', color: 'inherit', display: 'block' }}>
                <h3>{m.nombre} {m.apellido}</h3>
                <p>{m.perfil?.categoria?.nombre || 'Sin categoría'}</p>
                <p>{m.direccion?.ciudadEstado?.nombre || m.direccion?.ciudad_estado?.nombre || '—'}</p>
                {m.perfil?.estilo && <span className="badge">{m.perfil.estilo}</span>}
              </Link>
            </StaggerItem>
          ))}
        </StaggerGrid>
      )}
    </div>
  );
}
