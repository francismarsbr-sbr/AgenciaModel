# Deploy en Railway (demo para el jefe)

Guía paso a paso para publicar **Agencia Modelaje** (Laravel + React + PostgreSQL) en [Railway](https://railway.app).

> Las **videollamadas WebRTC/Reverb** en Railway requieren un servicio extra de WebSockets. Para la demo del jefe prioriza: registro, catálogo, wallet, reservas/escrow y depósitos. El video puede quedar para demo local.

---

## 1. Cuenta y CLI

1. Crea cuenta en https://railway.app (GitHub login es lo más fácil).
2. En tu PC (PowerShell):

```powershell
npm install -g @railway/cli
railway login
```

Se abre el navegador para autorizar.

---

## 2. Subir el código a GitHub (recomendado)

Railway despliega desde un repo Git.

```powershell
cd C:\Users\Dell\agencia-modelaje
git init -b main
git add .
git commit -m "Prepare Railway deploy"
```

Crea un repo vacío en GitHub (ej. `agencia-modelaje`) y:

```powershell
git remote add origin https://github.com/TU_USUARIO/agencia-modelaje.git
git push -u origin main
```

---

## 3. Crear proyecto en Railway

En el dashboard de Railway:

1. **New Project** → **Deploy from GitHub repo** → elige `agencia-modelaje`.
2. Añade base de datos: **+ New** → **Database** → **PostgreSQL**.
3. Vas a tener **2 servicios de app** (mismo repo, distinta carpeta):

### Servicio A — Backend (`backend`)

- Settings → **Root Directory**: `backend`
- Variables (Settings → Variables):

| Variable | Valor |
|----------|--------|
| `APP_NAME` | Agencia Modelaje |
| `APP_ENV` | production |
| `APP_DEBUG` | `false` |
| `APP_KEY` | genera con `php artisan key:generate --show` en local |
| `APP_URL` | `https://${{RAILWAY_PUBLIC_DOMAIN}}` (o la URL pública del servicio) |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | `${{Postgres.DATABASE_URL}}` |
| `DB_SSLMODE` | `require` |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `LOG_CHANNEL` | `stderr` |
| `BROADCAST_CONNECTION` | `log` |
| `FRONTEND_URL` | URL pública del frontend (paso B) |
| `SANCTUM_STATEFUL_DOMAINS` | dominio del frontend sin `https://` |
| `AGENCY_COMMISSION_PERCENT` | `10` |
| `ZELLE_ENABLED` | `true` |
| `PAGO_MOVIL_ENABLED` | `true` |

Genera `APP_KEY` en local:

```powershell
cd backend
php artisan key:generate --show
```

Copia el `base64:...` a Railway.

**Networking**: Generate Domain → copia la URL (ej. `https://agencia-api-production.up.railway.app`).

### Servicio B — Frontend (`frontend`)

- Settings → **Root Directory**: `frontend`
- Variables de **build** (importantes en el build de Vite):

| Variable | Valor |
|----------|--------|
| `VITE_API_URL` | `https://TU-API.up.railway.app/api/v1` |
| `VITE_API_ORIGIN` | `https://TU-API.up.railway.app` |

Generate Domain para el frontend.

Luego vuelve al backend y actualiza:

- `FRONTEND_URL` = URL del frontend
- `SANCTUM_STATEFUL_DOMAINS` = host del frontend (sin protocolo)

Redeploy del backend.

---

## 4. Seed (usuarios demo)

En Railway → servicio backend → **Settings** o pestaña **Shell** / CLI:

```bash
railway run -s backend php artisan db:seed --force
```

O desde la consola web del servicio:

```bash
php artisan db:seed --force
```

Credenciales demo (las del README):

- Admin: `francismar.sbr@gmail.com` / `Emma2407`
- Cliente: `cliente@agencia.com` / `password123`
- Modelo: `modelo@agencia.com` / `password123`

Tu jefe también puede **registrarse** como cliente desde la web.

---

## 5. Qué enviarle a tu jefe

```
Demo Agencia Modelaje
URL: https://TU-FRONTEND.up.railway.app

Opción 1: Regístrate como Cliente
Opción 2: Entra con cliente@agencia.com / password123

Explora modelos, wallet (recargas Zelle/Pago Móvil quedan pendientes de admin),
reservas con escrow y panel admin si quieres mostrárselo.
```

---

## 6. Costes / trial

Railway tiene trial con crédito. Si se acaba, el deploy se duerme.  
Para una demo de 1–2 semanas suele alcanzar; vigila el dashboard de uso.

---

## Troubleshooting

| Problema | Solución |
|----------|----------|
| CORS / login falla | `FRONTEND_URL` y `SANCTUM_STATEFUL_DOMAINS` deben coincidir con el dominio real del front |
| 500 al arrancar | Revisa logs; falta `APP_KEY` o `DB_URL` |
| Migraciones | El script `railway-start.sh` corre `migrate --force` al iniciar |
| Build frontend sin API | Las vars `VITE_*` deben estar en el servicio frontend **antes** del build |
| Video no conecta | Normal sin Reverb en Railway; resto del sistema sí funciona |

---

## Alternativa rápida sin GitHub

```powershell
cd backend
railway init
railway add --database postgres
railway up
```

Luego otro servicio para `frontend`. El flujo con GitHub es más estable para iterar.
