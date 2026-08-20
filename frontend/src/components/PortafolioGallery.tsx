import { useEffect, useState } from 'react';
import { motion, AnimatePresence } from 'framer-motion';
import { modeloService } from '../services/api';
import type { PortafolioItem } from '../services/api';

interface PortafolioGalleryProps {
  modeloId: number;
  inline?: PortafolioItem[];
}

export default function PortafolioGallery({ modeloId, inline }: PortafolioGalleryProps) {
  const [items, setItems] = useState<PortafolioItem[]>(inline || []);
  const [preview, setPreview] = useState<PortafolioItem | null>(null);

  useEffect(() => {
    if (!inline?.length) {
      modeloService.portafolio(modeloId).then((r) => setItems(r.data));
    }
  }, [modeloId, inline]);

  if (items.length === 0) return null;

  const fotos = items.filter((i) => i.tipo === 'foto');
  const videos = items.filter((i) => i.tipo === 'video');

  return (
    <div className="portafolio-gallery">
      <h3>Portafolio</h3>

      {fotos.length > 0 && (
        <div className="portafolio-grid">
          {fotos.map((item, i) => (
            <motion.div
              key={item.id}
              className="portafolio-item"
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: i * 0.05 }}
              whileHover={{ scale: 1.02 }}
            >
              <img
                src={item.url}
                alt={item.titulo || 'Portafolio'}
                onClick={() => setPreview(item)}
              />
              {item.titulo && <span className="portafolio-caption">{item.titulo}</span>}
            </motion.div>
          ))}
        </div>
      )}

      {videos.length > 0 && (
        <div className="portafolio-grid portafolio-grid-videos" style={{ marginTop: '1.5rem' }}>
          {videos.map((item, i) => (
            <motion.div
              key={item.id}
              className="portafolio-item portafolio-video"
              initial={{ opacity: 0, y: 20 }}
              animate={{ opacity: 1, y: 0 }}
              transition={{ delay: i * 0.05 }}
            >
              <video src={item.url} controls preload="metadata" />
              {item.titulo && <span className="portafolio-caption">{item.titulo}</span>}
            </motion.div>
          ))}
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
              initial={{ scale: 0.85 }}
              animate={{ scale: 1 }}
              exit={{ scale: 0.85 }}
            />
            <button type="button" className="lightbox-close" onClick={() => setPreview(null)}>×</button>
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  );
}
