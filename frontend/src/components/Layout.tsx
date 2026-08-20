import { Link, Outlet, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { useToast } from '../context/ToastContext';
import PageTransition from './PageTransition';
import './Layout.css';

export default function Layout() {
  const { user, logout } = useAuth();
  const toast = useToast();
  const navigate = useNavigate();

  const handleLogout = async () => {
    await logout();
    toast.info('Sesión cerrada', 'Hasta pronto');
    navigate('/login');
  };

  return (
    <div className="layout">
      <header className="header">
        <Link to="/" className="logo">
          AGENCIA<span>MODELAJE</span>
        </Link>
        <nav>
          <Link to="/">Inicio</Link>
          {user ? (
            <>
              <Link to="/modelos">Modelos</Link>
              <Link to="/servicios">Servicios</Link>
              {user.rol.slug === 'admin' && <Link to="/admin">Administración</Link>}
              <Link to="/dashboard">Mi cuenta</Link>
              {user.rol.slug !== 'admin' && <Link to="/wallet">Wallet</Link>}
              {user.rol.slug !== 'admin' && <Link to="/video">Video</Link>}
              <Link to="/reservas">Reservas</Link>
              <button type="button" onClick={handleLogout} className="btn-link">
                Salir
              </button>
            </>
          ) : (
            <>
              <Link to="/login">Entrar</Link>
              <Link to="/register" className="btn-primary-sm">
                Registrarse
              </Link>
            </>
          )}
        </nav>
      </header>
      <main className="main">
        <PageTransition>
          <Outlet />
        </PageTransition>
      </main>
      <footer className="footer">
        <p>© 2026 Agencia de Modelaje — Elegancia · Profesionalismo · Talento</p>
      </footer>
    </div>
  );
}
