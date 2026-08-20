# Agencia de Modelaje

Sistema web para agencia de modelaje — React + Laravel + PostgreSQL.

## Inicio rápido

```bash
# 1. Levantar PostgreSQL
docker compose up -d

# 2. Backend
cd backend
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve

# 3. Frontend
cd frontend
npm install
npm run dev
```

Ver **[DOCUMENTACION.md](./DOCUMENTACION.md)** para la documentación completa.

## Demo en la nube (para mostrar a tu jefe)

- **[RENDER.md](./RENDER.md)** — guía paso a paso en Render (recomendada)
- **[RAILWAY.md](./RAILWAY.md)** — alternativa en Railway

## Credenciales demo

- Admin: `francismar.sbr@gmail.com` / `Emma2407` (Venezuela)
- Modelo: `modelo@agencia.com` / `password123`
- Cliente: `cliente@agencia.com` / `password123`
