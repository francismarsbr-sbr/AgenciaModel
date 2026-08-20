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

## Demo en Railway (para mostrar a tu jefe)

Sigue **[RAILWAY.md](./RAILWAY.md)**: deploy con PostgreSQL + API + frontend y URL pública para registro/pruebas.

## Credenciales demo

- Admin: `francismar.sbr@gmail.com` / `Emma2407` (Venezuela)
- Modelo: `modelo@agencia.com` / `password123`
- Cliente: `cliente@agencia.com` / `password123`
