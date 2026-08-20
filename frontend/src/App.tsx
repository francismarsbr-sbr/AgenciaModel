import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider } from './context/AuthContext';
import { ToastProvider } from './context/ToastContext';
import Layout from './components/Layout';
import AdminLayout from './components/AdminLayout';
import AdminRoute from './components/AdminRoute';
import Home from './pages/Home';
import Login from './pages/Login';
import Register from './pages/Register';
import RecuperarPassword from './pages/RecuperarPassword';
import Modelos from './pages/Modelos';
import ModeloDetalle from './pages/ModeloDetalle';
import Servicios from './pages/Servicios';
import Reservas from './pages/Reservas';
import Dashboard from './pages/Dashboard';
import AdminDashboard from './pages/admin/AdminDashboard';
import AdminPaises from './pages/admin/AdminPaises';
import AdminCiudades from './pages/admin/AdminCiudades';
import AdminCategorias from './pages/admin/AdminCategorias';
import AdminServicios from './pages/admin/AdminServicios';
import AdminUsuarios from './pages/admin/AdminUsuarios';
import AdminManualPayments from './pages/admin/AdminManualPayments';
import AdminBookings from './pages/admin/AdminBookings';
import Wallet from './pages/Wallet';
import VideoSessions from './pages/VideoSessions';
import './styles/theme.css';
import './components/Layout.css';

function App() {
  return (
    <ToastProvider>
      <AuthProvider>
        <BrowserRouter>
          <Routes>
            <Route element={<Layout />}>
              <Route path="/" element={<Home />} />
              <Route path="/login" element={<Login />} />
              <Route path="/register" element={<Register />} />
              <Route path="/recuperar-password" element={<RecuperarPassword />} />
              <Route path="/modelos" element={<Modelos />} />
              <Route path="/modelos/:id" element={<ModeloDetalle />} />
              <Route path="/servicios" element={<Servicios />} />
              <Route path="/reservas" element={<Reservas />} />
              <Route path="/dashboard" element={<Dashboard />} />
              <Route path="/wallet" element={<Wallet />} />
              <Route path="/video" element={<VideoSessions />} />
              <Route path="/video/:id" element={<VideoSessions />} />
            </Route>

            <Route element={<AdminRoute />}>
              <Route path="/admin" element={<AdminLayout />}>
                <Route index element={<AdminDashboard />} />
                <Route path="paises" element={<AdminPaises />} />
                <Route path="ciudades" element={<AdminCiudades />} />
                <Route path="categorias" element={<AdminCategorias />} />
                <Route path="servicios" element={<AdminServicios />} />
                <Route path="usuarios" element={<AdminUsuarios />} />
                <Route path="depositos-manuales" element={<AdminManualPayments />} />
                <Route path="disputas" element={<AdminBookings />} />
              </Route>
            </Route>

            <Route path="*" element={<Navigate to="/" replace />} />
          </Routes>
        </BrowserRouter>
      </AuthProvider>
    </ToastProvider>
  );
}

export default App;
