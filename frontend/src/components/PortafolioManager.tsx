import { useEffect, useRef, useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { portafolioService } from '../services/api';
import type { PortafolioItem } from '../services/api';
import { useToast } from '../context/ToastContext';

function getApiError(err: unknown): string {
  const data = (err as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } })?.response?.data;
  if (data?.errors) return Object.values(data.errors).flat().join(' ');
  return data?.message || 'Error al procesar el archivo';
}

export default function PortafolioManager() {
  const toast = useToast();
  const [items, setItems] = useState<PortafolioItem[]>([]);
  const [tipo, setTipo] = useState<'foto' | 'video'>('foto');
  const [titulo, setTitulo] = useState('');
  const [loading, setLoading] = useState(false);
  const [preview, setPreview] = useState<PortafolioItem | null>(null);
  const fileRef = useRef<HTMLInputElement>(null);

  const load = () => portafolioService.list().then((r) => setItems(r.data));
  useEffect(() => { load(); }, []);

  const upload = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    setLoading(true);
    toast.info('Subiendo archivo', 'Esto puede tomar unos segundos...');

    const formData = new FormData();
    formData.append('archivo', file);
    formData.append('tipo', tipo);
    if (titulo) formData.append('titulo', titulo);

    try {
      await portafolioService.upload(formData);
      toast.success(
        tipo === 'foto' ? 'Foto agregada' : 'Video agregado',
        'Tu portafolio se actualizó correctamente'
      );
      setTitulo('');
      if (fileRef.current) fileRef.current.value = '';
      load();
    } catch (err) {
      toast.error('No se pudo subir', getApiError(err));
    } finally {
      setLoading(false);
    }
  };

  const remove = async (id: number) => {
    if (!confirm('¿Eliminar este elemento del portafolio?')) return;
    try {
      await portafolioService.delete(id);
      toast.success('Eliminado', 'El elemento se quitó del portafolio');
      load();
    } catch (err) {
      toast.error('No se pudo eliminar', getApiError(err));
    }
  };

  const fotos = items.filter((i) => i.tipo === 'foto');
  const videos = items.filter((i) => i.tipo === 'video');

  return (
    <div className="portafolio-manager">
      <h3>Mi portafolio</h3>
      <p style={{ color: 'var(--text-secondary)', fontSize: '0.9rem', marginBottom: '1.5rem' }}>
        Sube fotografías (JPG, PNG, WebP) y videos (MP4, WebM) para mostrar tu trabajo profesional.
      </p>

      <div className="portafolio-upload">
        <div className="admin-form-grid">
          <div className="form-group">
            <label>Tipo</label>
            <select value={tipo} onChange={(e) => setTipo(e.target.value as 'foto' | 'video')}>
              <option value="foto">Fotografía</option>
              <option value="video">Video</option>
            </select>
          </div>
          <div className="form-group">
            <label>Título (opcional)</label>
            <input value={titulo} onChange={(e) => setTitulo(e.target.value)} placeholder="Ej: Sesión editorial 2026" />
          </div>
          <div className="form-group">
            <label>Archivo</label>
            <input
              ref={fileRef}
              type="file"
              accept={tipo === 'foto' ? 'image/jpeg,image/png,image/webp,image/gif' : 'video/mp4,video/webm,video/quicktime'}
              onChange={upload}
              disabled={loading}
            />
          </div>
        </div>
        {loading && <p style={{ color: 'var(--accent)' }}>Subiendo archivo...</p>}
      </div>

      {fotos.length > 0 && (
        <div className="portafolio-section">
          <h4>Fotografías ({fotos.length})</h4>
          <div className="portafolio-grid">
            <AnimatePresence>
              {fotos.map((item) => (
                <motion.div
                  key={item.id}
                  className="portafolio-item"
                  layout
                  initial={{ opacity: 0, scale: 0.9 }}
                  animate={{ opacity: 1, scale: 1 }}
                  exit={{ opacity: 0, scale: 0.9 }}
                >
                  <img
                    src={item.url}
                    alt={item.titulo || 'Portafolio'}
                    onClick={() => setPreview(item)}
                  />
                  <div className="portafolio-item-overlay">
                    {item.titulo && <span>{item.titulo}</span>}
                    <button type="button" className="btn-danger" onClick={() => remove(item.id)}>Eliminar</button>
                  </div>
                </motion.div>
              ))}
            </AnimatePresence>
          </div>
        </div>
      )}

      {videos.length > 0 && (
        <div className="portafolio-section">
          <h4>Videos ({videos.length})</h4>
          <div className="portafolio-grid portafolio-grid-videos">
            {videos.map((item) => (
              <motion.div
                key={item.id}
                className="portafolio-item portafolio-video"
                initial={{ opacity: 0, y: 16 }}
                animate={{ opacity: 1, y: 0 }}
              >
                <video src={item.url} controls preload="metadata" />
                <div className="portafolio-item-info">
                  {item.titulo && <span>{item.titulo}</span>}
                  <button type="button" className="btn-danger" onClick={() => remove(item.id)}>Eliminar</button>
                </div>
              </motion.div>
            ))}
          </div>
        </div>
      )}

      {items.length === 0 && !loading && (
        <div className="portafolio-empty">
          <p>Aún no tienes contenido en tu portafolio.</p>
          <p style={{ fontSize: '0.85rem' }}>Sube tu primera foto o video arriba.</p>
        </div>
      )}

      <AnimatePresence>
        {preview && (
          <motion.div
            className="portafolio-lightbox"
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={() => setPreview(null)}
          >
            <motion.img
              src={preview.url}
              alt={preview.titulo || ''}
              initial={{ scale: 0.8 }}
              animate={{ scale: 1 }}
              exit={{ scale: 0.8 }}
              onClick={(e) => e.stopPropagation()}
            />
            <button type="button" className="lightbox-close" onClick={() => setPreview(null)}>×</button>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}
