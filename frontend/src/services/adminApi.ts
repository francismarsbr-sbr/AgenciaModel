import api from './api';
import type { ManualPaymentReport } from './api';

export interface AdminStats {
  usuarios: number;
  modelos: number;
  clientes: number;
  reservas: number;
  reservas_pendientes: number;
  paises: number;
  ciudades: number;
}

export interface AdminPais {
  id: number;
  nombre: string;
  codigo_iso?: string;
  activo: boolean;
  ciudades_estados_count?: number;
}

export interface AdminCiudad {
  id: number;
  nombre: string;
  pais_id: number;
  activo: boolean;
  pais?: AdminPais;
}

export interface AdminCategoria {
  id: number;
  nombre: string;
  descripcion?: string;
  perfiles_count?: number;
  servicios_count?: number;
}

export interface AdminServicio {
  id: number;
  descripcion: string;
  precio_base: string | number;
  duracion_minutos: number;
  categoria_id?: number;
  activo: boolean;
  categoria?: AdminCategoria;
}

export interface AdminRol {
  id: number;
  nombre: string;
  slug: string;
}

export interface AdminUsuario {
  id: number;
  nombre: string;
  apellido: string;
  email: string;
  estatus: string;
  rol: AdminRol;
  direccion?: {
    pais?: AdminPais;
    ciudad_estado?: { nombre: string };
    ciudadEstado?: { nombre: string };
  };
}

export const adminService = {
  stats: () => api.get<AdminStats>('/admin/stats'),

  paises: {
    list: () => api.get<AdminPais[]>('/admin/paises'),
    create: (data: Partial<AdminPais>) => api.post<AdminPais>('/admin/paises', data),
    update: (id: number, data: Partial<AdminPais>) => api.put<AdminPais>(`/admin/paises/${id}`, data),
    delete: (id: number) => api.delete(`/admin/paises/${id}`),
  },

  ciudades: {
    list: (paisId?: number) => api.get<AdminCiudad[]>('/admin/ciudades', { params: paisId ? { pais_id: paisId } : {} }),
    create: (data: Partial<AdminCiudad>) => api.post<AdminCiudad>('/admin/ciudades', data),
    update: (id: number, data: Partial<AdminCiudad>) => api.put<AdminCiudad>(`/admin/ciudades/${id}`, data),
    delete: (id: number) => api.delete(`/admin/ciudades/${id}`),
  },

  categorias: {
    list: () => api.get<AdminCategoria[]>('/admin/categorias'),
    create: (data: Partial<AdminCategoria>) => api.post<AdminCategoria>('/admin/categorias', data),
    update: (id: number, data: Partial<AdminCategoria>) => api.put<AdminCategoria>(`/admin/categorias/${id}`, data),
    delete: (id: number) => api.delete(`/admin/categorias/${id}`),
  },

  servicios: {
    list: () => api.get<AdminServicio[]>('/admin/servicios'),
    create: (data: Partial<AdminServicio>) => api.post<AdminServicio>('/admin/servicios', data),
    update: (id: number, data: Partial<AdminServicio>) => api.put<AdminServicio>(`/admin/servicios/${id}`, data),
    delete: (id: number) => api.delete(`/admin/servicios/${id}`),
  },

  usuarios: {
    list: (params?: { rol?: string; search?: string }) => api.get<{ data: AdminUsuario[] }>('/admin/usuarios', { params }),
    roles: () => api.get<AdminRol[]>('/admin/roles'),
    create: (data: Record<string, unknown>) => api.post<AdminUsuario>('/admin/usuarios', data),
    update: (id: number, data: Record<string, unknown>) => api.put<AdminUsuario>(`/admin/usuarios/${id}`, data),
    delete: (id: number) => api.delete(`/admin/usuarios/${id}`),
  },

  /** Solo recargas manuales (Zelle / Pago Móvil). No interviene en pagos cliente ↔ modelo. */
  manualPayments: {
    list: (params?: { status?: string; method?: string }) =>
      api.get<{ data: ManualPaymentReport[] }>('/admin/manual-payments', { params }),
    approve: (id: number, review_notes?: string) =>
      api.post(`/admin/manual-payments/${id}/approve`, { review_notes }),
    reject: (id: number, review_notes: string) =>
      api.post(`/admin/manual-payments/${id}/reject`, { review_notes }),
  },
};

export function getApiError(err: unknown): string {
  const data = (err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } })?.response?.data;
  if (data?.errors) return Object.values(data.errors).flat().join(' ');
  return data?.message || 'Ocurrió un error';
}
