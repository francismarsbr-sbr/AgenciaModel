import { createContext, useCallback, useContext, useMemo, useState } from 'react';
import type { ReactNode } from 'react';
import ToastContainer from '../components/ToastContainer';

export type ToastType = 'success' | 'error' | 'info' | 'warning';

export interface Toast {
  id: string;
  type: ToastType;
  title: string;
  message?: string;
  duration?: number;
}

interface ToastContextType {
  notify: (toast: Omit<Toast, 'id'>) => void;
  success: (title: string, message?: string) => void;
  error: (title: string, message?: string) => void;
  info: (title: string, message?: string) => void;
  warning: (title: string, message?: string) => void;
  dismiss: (id: string) => void;
}

const ToastContext = createContext<ToastContextType | null>(null);

function createId() {
  return `${Date.now()}-${Math.random().toString(36).slice(2, 8)}`;
}

export function ToastProvider({ children }: { children: ReactNode }) {
  const [toasts, setToasts] = useState<Toast[]>([]);

  const dismiss = useCallback((id: string) => {
    setToasts((prev) => prev.filter((t) => t.id !== id));
  }, []);

  const notify = useCallback((toast: Omit<Toast, 'id'>) => {
    const id = createId();
    setToasts((prev) => [...prev, { ...toast, id, duration: toast.duration ?? 4200 }]);
  }, []);

  const success = useCallback(
    (title: string, message?: string) => notify({ type: 'success', title, message }),
    [notify]
  );
  const error = useCallback(
    (title: string, message?: string) => notify({ type: 'error', title, message }),
    [notify]
  );
  const info = useCallback(
    (title: string, message?: string) => notify({ type: 'info', title, message }),
    [notify]
  );
  const warning = useCallback(
    (title: string, message?: string) => notify({ type: 'warning', title, message }),
    [notify]
  );

  const value = useMemo(
    () => ({ notify, success, error, info, warning, dismiss }),
    [notify, success, error, info, warning, dismiss]
  );

  return (
    <ToastContext.Provider value={value}>
      {children}
      <ToastContainer toasts={toasts} onDismiss={dismiss} />
    </ToastContext.Provider>
  );
}

export function useToast() {
  const ctx = useContext(ToastContext);
  if (!ctx) throw new Error('useToast debe usarse dentro de ToastProvider');
  return ctx;
}
