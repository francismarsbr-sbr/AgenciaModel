import axios from 'axios';
import API_URL from '../config/api';

const api = axios.create({
  baseURL: API_URL,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
});

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  if (config.data instanceof FormData) {
    delete config.headers['Content-Type'];
  }
  return config;
});

export default api;

export interface User {
  id: number;
  nombre: string;
  apellido: string;
  email: string;
  estatus: string;
  rol: { id: number; nombre: string; slug: string };
  direccion?: {
    pais_id?: number;
    ciudad_estado_id?: number;
    zona_cobertura?: string;
    pais?: { id: number; nombre: string };
    ciudad_estado?: { id: number; nombre: string };
    ciudadEstado?: { id: number; nombre: string };
  };
  wallet?: { balance_fiat: string; binance_crypto: string; wallet_address?: string };
  perfil?: Perfil;
}

export interface Perfil {
  id: number;
  categoria_id?: number | null;
  medidas?: string;
  color_ojos?: string;
  color_cabello?: string;
  etnia?: string;
  estilo?: string;
  idiomas?: string[];
  portafolio_url?: string;
  categoria?: { id: number; nombre: string };
  portafolio_items?: PortafolioItem[];
  portafolioItems?: PortafolioItem[];
}

export interface PortafolioItem {
  id: number;
  perfil_id: number;
  tipo: 'foto' | 'video';
  titulo?: string;
  descripcion?: string;
  url: string;
  mime_type?: string;
  orden: number;
  activo: boolean;
}

export interface Categoria {
  id: number;
  nombre: string;
  descripcion?: string;
  perfiles_count?: number;
}

export interface Servicio {
  id: number;
  descripcion: string;
  precio_base: string;
  duracion_minutos: number;
  categoria?: Categoria;
}

export interface Reserva {
  id: number;
  programado_en: string;
  estatus: string;
  estatus_pago?: string;
  metodo_pago?: string | null;
  pagado_en?: string | null;
  precio_total: string;
  notas?: string;
  modelo?: User;
  cliente?: User;
  servicio?: Servicio;
  booking?: Booking | null;
}

export interface Booking {
  id: number;
  client_id: number;
  model_id: number;
  reserva_id?: number | null;
  amount: string;
  currency: string;
  status: 'requested' | 'accepted' | 'in_progress' | 'completed' | 'disputed' | 'cancelled';
  verification_code?: string | null;
  agency_commission_percent?: string;
  agency_fee_amount?: string;
  model_payout_amount?: string;
  funds_held?: boolean;
  funds_settled?: boolean;
  dispute_reason?: string | null;
  expires_at?: string | null;
  client?: User;
  model?: User;
  reserva?: Reserva;
}

export interface Disponibilidad {
  id: number;
  dias_semana: string[];
  hora_inicio: string;
  hora_fin: string;
  activo: boolean;
}

export interface Pais {
  id: number;
  nombre: string;
  codigo_iso?: string;
}

export interface CiudadEstado {
  id: number;
  nombre: string;
  pais_id: number;
}

export const ubicacionService = {
  paises: () => api.get<Pais[]>('/paises'),
  ciudadesEstados: (paisId: number) =>
    api.get<CiudadEstado[]>(`/paises/${paisId}/ciudades-estados`),
};

export const authService = {
  login: (email: string, password: string) =>
    api.post<{ user: User; token: string }>('/login', { email, password }),
  register: (data: Record<string, unknown>) =>
    api.post<{ user: User; token: string }>('/register', data),
  logout: () => api.post('/logout'),
  me: () => api.get<User>('/me'),
  verificarEmail: (email: string) =>
    api.post<{ message: string; email: string; nombre: string }>('/password/verificar-email', { email }),
  recuperarPassword: (data: { email: string; password: string; password_confirmation: string }) =>
    api.post<{ message: string }>('/password/recuperar', data),
};

export const modeloService = {
  list: (params?: Record<string, string>) => api.get('/modelos', { params }),
  get: (id: number) => api.get<User>(`/modelos/${id}`),
  updatePerfil: (data: Partial<Perfil>) => api.put('/perfil', data),
  addDisponibilidad: (data: Omit<Disponibilidad, 'id' | 'activo'>) =>
    api.post('/disponibilidades', data),
  deleteDisponibilidad: (id: number) => api.delete(`/disponibilidades/${id}`),
  portafolio: (modeloId: number) => api.get<PortafolioItem[]>(`/modelos/${modeloId}/portafolio`),
};

export const portafolioService = {
  list: () => api.get<PortafolioItem[]>('/portafolio'),
  upload: (formData: FormData) =>
    api.post<PortafolioItem>('/portafolio', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    }),
  update: (id: number, data: Partial<PortafolioItem>) =>
    api.put<PortafolioItem>(`/portafolio/${id}`, data),
  delete: (id: number) => api.delete(`/portafolio/${id}`),
};

export const catalogService = {
  categorias: () => api.get<Categoria[]>('/categorias'),
  servicios: () => api.get<Servicio[]>('/servicios'),
};

export const reservaService = {
  list: () => api.get<{ data: Reserva[] }>('/reservas'),
  create: (data: {
    modelo_id: number;
    servicio_id: number;
    programado_en: string;
    notas?: string;
  }) => api.post<Reserva>('/reservas', data),
  updateStatus: (id: number, estatus: string) =>
    api.patch(`/reservas/${id}/estatus`, { estatus }),
};

export const bookingService = {
  list: (params?: { status?: string }) =>
    api.get<{ data: Booking[] }>('/bookings', { params }),
  get: (id: number) => api.get<Booking>(`/bookings/${id}`),
  fundFromReserva: (reservaId: number, currency: 'USD' | 'USDT' = 'USD') =>
    api.post<{ message: string; booking: Booking }>(`/bookings/from-reserva/${reservaId}`, {
      currency,
    }),
  accept: (id: number) => api.post<{ message: string; booking: Booking }>(`/bookings/${id}/accept`),
  cancel: (id: number, reason?: string) =>
    api.post<{ message: string; booking: Booking }>(`/bookings/${id}/cancel`, { reason }),
  inProgress: (id: number) =>
    api.post<{ message: string; booking: Booking }>(`/bookings/${id}/in-progress`),
  verify: (id: number, verification_code: string) =>
    api.post<{ message: string; booking: Booking }>(`/bookings/${id}/verify`, { verification_code }),
  dispute: (id: number, reason: string) =>
    api.post<{ message: string; booking: Booking }>(`/bookings/${id}/dispute`, { reason }),
};

export const walletService = {
  get: () => api.get<Wallet>('/wallet'),
  historial: () => api.get<{ data: WalletTransaction[] }>('/wallet/historial'),
  gateways: () => api.get<WalletGatewaysResponse>('/wallet/gateways'),
  initiateDeposit: (data: { gateway: string; amount: number; asset?: string }) =>
    api.post('/wallet/deposits', data),
  reportManual: (form: FormData) =>
    api.post('/wallet/deposits/manual', form),
  myManualReports: () =>
    api.get<{ data: ManualPaymentReport[] }>('/wallet/deposits/manual'),
  /** @deprecated Usa bookingService.fundFromReserva — retiene en escrow */
  pagarReserva: (reservaId: number, tipo: 'USD' | 'USDT') =>
    api.post<{ message: string; reserva: Reserva; wallet: Wallet; booking?: Booking }>(
      `/wallet/pagar/${reservaId}`,
      { tipo }
    ),
};

export interface Wallet {
  id: number;
  balance: string;
  currency: string;
  balance_fiat: string;
  binance_crypto: string;
  balance_usdt: string;
  balance_held: string;
  wallet_address?: string;
  transactions?: WalletTransaction[];
}

export interface WalletTransaction {
  id: number;
  type: string;
  amount: string;
  currency: string;
  gateway?: string;
  reference_id?: string;
  status: string;
  description?: string;
  created_at: string;
  balance_before?: string;
  balance_after?: string;
}

export interface ManualPaymentReport {
  id: number;
  method: 'zelle' | 'pago_movil';
  amount: string;
  currency: string;
  reference_number: string;
  sender_name?: string;
  sender_phone?: string;
  sender_bank?: string;
  status: 'pending' | 'approved' | 'rejected';
  notes?: string;
  review_notes?: string;
  paid_at?: string;
  created_at: string;
  user?: { id: number; nombre: string; apellido: string; email: string };
}

export interface WalletGatewaysResponse {
  gateways: { name: string; enabled: boolean }[];
  zelle: { destination_email?: string; destination_name?: string };
  pago_movil: {
    bank?: string;
    phone?: string;
    id_number?: string;
    account_holder?: string;
  };
}

export interface VideoSession {
  id: number;
  client_id: number;
  model_id: number;
  rate_per_minute: string;
  status: 'scheduled' | 'active' | 'ended' | 'cancelled';
  started_at?: string | null;
  ended_at?: string | null;
  prepaid_minutes: number;
  held_amount: string;
  billed_amount: string;
  tips_amount: string;
  billed_minutes: number;
  room_code: string;
  end_reason?: string | null;
  client?: User;
  model?: User;
}

export const videoService = {
  list: () => api.get<{ data: VideoSession[] }>('/video-sessions'),
  create: (data: { model_id: number; rate_per_minute?: number; prepaid_minutes?: number }) =>
    api.post<{ message: string; session: VideoSession; config: { prepaid_cost: number } }>(
      '/video-sessions',
      data
    ),
  get: (id: number) => api.get<VideoSession>(`/video-sessions/${id}`),
  start: (id: number) => api.post<{ message: string; session: VideoSession }>(`/video-sessions/${id}/start`),
  end: (id: number) => api.post<{ message: string; session: VideoSession }>(`/video-sessions/${id}/end`),
  cancel: (id: number) => api.post<{ message: string; session: VideoSession }>(`/video-sessions/${id}/cancel`),
  tip: (id: number, amount: number, message?: string) =>
    api.post(`/video-sessions/${id}/tip`, { amount, message }),
  react: (id: number, emoji: string) => api.post(`/video-sessions/${id}/react`, { emoji }),
  signal: (id: number, type: string, payload: Record<string, unknown>) =>
    api.post(`/video-sessions/${id}/signal`, { type, payload }),
  heartbeat: (id: number) =>
    api.post<{ session: VideoSession }>(`/video-sessions/${id}/heartbeat`),
};
