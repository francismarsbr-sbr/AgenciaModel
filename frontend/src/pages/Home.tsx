import { Link } from 'react-router-dom';
import { FadeIn } from '../components/PageTransition';

export default function Home() {
  return (
    <section className="hero">
      <FadeIn>
        <h1>AGENCIA DE MODELAJE</h1>
        <p>
          Conectamos talento excepcional con las mejores oportunidades.
          Reservas, portafolios y gestión profesional en una plataforma elegante.
        </p>
        <div className="hero-actions">
          <Link to="/modelos" className="btn-primary">Explorar modelos</Link>
          <Link to="/register" className="btn-outline">Unirme ahora</Link>
        </div>
      </FadeIn>

      <div className="grid" style={{ marginTop: '4rem' }}>
        <FadeIn delay={0.15}>
          <div className="card">
            <h3>Modelos</h3>
            <p>Perfiles profesionales con categorías, disponibilidad y portafolio.</p>
          </div>
        </FadeIn>
        <FadeIn delay={0.25}>
          <div className="card">
            <h3>Reservas</h3>
            <p>Agenda sesiones fotográficas, campañas y eventos de forma sencilla.</p>
          </div>
        </FadeIn>
        <FadeIn delay={0.35}>
          <div className="card">
            <h3>Wallet</h3>
            <p>Gestión de pagos fiat y crypto integrada en la plataforma.</p>
          </div>
        </FadeIn>
      </div>
    </section>
  );
}
