import { useEffect } from 'react';
import { AnimatePresence, motion } from 'framer-motion';
import type { Toast, ToastType } from '../context/ToastContext';
import './Toast.css';

const icons: Record<ToastType, string> = {
  success: '✓',
  error: '!',
  info: 'i',
  warning: '⚠',
};

const titles: Record<ToastType, string> = {
  success: 'Éxito',
  error: 'Error',
  info: 'Info',
  warning: 'Atención',
};

interface Props {
  toasts: Toast[];
  onDismiss: (id: string) => void;
}

function ToastItem({ toast, onDismiss }: { toast: Toast; onDismiss: (id: string) => void }) {
  useEffect(() => {
    const timer = setTimeout(() => onDismiss(toast.id), toast.duration ?? 4200);
    return () => clearTimeout(timer);
  }, [toast, onDismiss]);

  return (
    <motion.div
      layout
      className={`toast toast-${toast.type}`}
      initial={{ opacity: 0, x: 80, scale: 0.92 }}
      animate={{ opacity: 1, x: 0, scale: 1 }}
      exit={{ opacity: 0, x: 60, scale: 0.95, transition: { duration: 0.22 } }}
      transition={{ type: 'spring', stiffness: 380, damping: 28 }}
      role="status"
    >
      <div className="toast-glow" />
      <div className="toast-icon" aria-hidden>
        <span>{icons[toast.type]}</span>
      </div>
      <div className="toast-body">
        <strong>{toast.title || titles[toast.type]}</strong>
        {toast.message && <p>{toast.message}</p>}
      </div>
      <button type="button" className="toast-close" onClick={() => onDismiss(toast.id)} aria-label="Cerrar">
        ×
      </button>
      <motion.div
        className="toast-progress"
        initial={{ scaleX: 1 }}
        animate={{ scaleX: 0 }}
        transition={{ duration: (toast.duration ?? 4200) / 1000, ease: 'linear' }}
      />
    </motion.div>
  );
}

export default function ToastContainer({ toasts, onDismiss }: Props) {
  return (
    <div className="toast-viewport" aria-live="polite">
      <AnimatePresence mode="popLayout">
        {toasts.map((toast) => (
          <ToastItem key={toast.id} toast={toast} onDismiss={onDismiss} />
        ))}
      </AnimatePresence>
    </div>
  );
}
