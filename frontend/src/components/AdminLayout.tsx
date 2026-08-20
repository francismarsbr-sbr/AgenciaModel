import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import PageTransition from './PageTransition';
import './Layout.css';

const navItems = [
  { to: '/admin', label: 'Dashboard', end: true },
  { to: '/admin/depositos-manuales', label: 'Depósitos Zelle / Pago Móvil' },
  { to: '/admin/disputas', label: 'Disputas escrow' },
  { to: '/admin/paises', label: 'Países' },
  { to: '/admin/ciudades', label: 'Ciudades / Estados' },
  { to: '/admin/categorias', label: 'Categorías' },
  { to: '/admin/servicios', label: 'Servicios' },
  { to: '/admin/usuarios', label: 'Usuarios' },
];

export default function AdminLayout() {
  const { user, logout } = useAuth();
  const navigate = useNavigate();

  const handleLogout = async () => {
    await logout();
    navigate('/login');
  };

  return (
    <div className="admin-layout">
      <aside className="admin-sidebar">
        <Link to="/" className="logo">
          AGENCIA<span>MODELAJE</span>
        </Link>
        <nav className="admin-nav">
          {navItems.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.end}
              className={({ isActive }) => (isActive ? 'active' : '')}
            >
              {item.label}
            </NavLink>
          ))}
        </nav>
        <div style={{ padding: '1rem 1.5rem', borderTop: '1px solid var(--border-subtle)' }}>
          <p style={{ fontSize: '0.8rem', color: 'var(--text-muted)', margin: '0 0 0.5rem' }}>
            {user?.nombre} {user?.apellido}
          </p>
          <span className="badge admin">Administrador</span>
          <div style={{ marginTop: '1rem', display: 'flex', flexDirection: 'column', gap: '0.5rem' }}>
            <Link to="/" style={{ fontSize: '0.8rem', color: 'var(--text-secondary)' }}>← Ver sitio</Link>
            <button type="button" className="btn-link" onClick={handleLogout} style={{ textAlign: 'left' }}>
              Cerrar sesión
            </button>
          </div>
        </div>
      </aside>
      <main className="admin-content">
        <PageTransition>
          <Outlet />
        </PageTransition>
      </main>
    </div>
  );
}
