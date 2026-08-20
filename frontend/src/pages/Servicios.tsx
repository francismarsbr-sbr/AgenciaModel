import { useEffect, useState } from 'react';
import { catalogService } from '../services/api';
import type { Servicio } from '../services/api';

export default function Servicios() {
  const [servicios, setServicios] = useState<Servicio[]>([]);

  useEffect(() => {
    catalogService.servicios().then((r) => setServicios(r.data));
  }, []);

  return (
    <div>
      <h2>Servicios disponibles</h2>
      <div className="grid" style={{ marginTop: '2rem' }}>
        {servicios.map((s) => (
          <div key={s.id} className="card">
            <h3>{s.descripcion}</h3>
            <p><strong>Precio base:</strong> ${s.precio_base} USD</p>
            <p><strong>Duración:</strong> {s.duracion_minutos} minutos</p>
            {s.categoria && <span className="badge">{s.categoria.nombre}</span>}
          </div>
        ))}
      </div>
    </div>
  );
}
