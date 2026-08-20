# Deploy en Render — guía paso a paso

Publicar **Agencia de Modelaje** (Laravel + React + PostgreSQL) en [Render](https://render.com) usando el repo:

**https://github.com/francismarsbr-sbr/AgenciaModel**

Vas a crear **3 cosas**:
1. Base de datos PostgreSQL  
2. Servicio Web (API Laravel — carpeta `backend`)  
3. Static Site (React — carpeta `frontend`)

---

## Paso 0 — Cuenta

1. Entra a https://render.com  
2. **Sign up** / **Get Started** con tu cuenta de **GitHub**  
3. Autoriza el acceso al repo `AgenciaModel`

---

## Paso 1 — PostgreSQL

1. Dashboard → **New +** → **PostgreSQL**  
2. Nombre: `agencia-db`  
3. Región: la más cercana (ej. Oregon)  
4. Plan: **Free** (para la demo)  
5. **Create Database**  
6. Cuando esté lista, abre la DB → pestaña **Info** / **Connections**  
7. Copia la **Internal Database URL** (o External si te la pide).  
   Se ve parecida a:  
   `postgresql://usuario:clave@host:5432/nombre`

Guárdala: la usarás como `DB_URL` / `DATABASE_URL`.

> En el plan free la DB se “duerme” tras inactividad; el primer request puede tardar ~30–60 s.

---

## Paso 2 — Backend (API Laravel)

1. **New +** → **Web Service**  
2. Conecta el repo **AgenciaModel**  
3. Configura:

| Campo | Valor |
|--------|--------|
| Name | `agencia-api` |
| Region | la misma que la DB |
| Root Directory | `backend` |
| Runtime | **Docker** |
| Dockerfile Path | `Dockerfile` (queda por defecto en `backend`) |
| Instance type | **Free** |

4. **Environment** → Add Environment Variable:

| Key | Value |
|-----|--------|
| `APP_NAME` | `Agencia Modelaje` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | *(ver abajo cómo generarla)* |
| `APP_URL` | `https://agencia-api.onrender.com` *(ajusta al dominio que Render te asigne)* |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | *(pega la URL de Postgres del Paso 1)* |
| `DB_SSLMODE` | `require` |
| `LOG_CHANNEL` | `stderr` |
| `SESSION_DRIVER` | `database` |
| `CACHE_STORE` | `database` |
| `QUEUE_CONNECTION` | `database` |
| `BROADCAST_CONNECTION` | `log` |
| `FRONTEND_URL` | *(la pondrás cuando exista el front; ej. `https://agencia-web.onrender.com`)* |
| `SANCTUM_STATEFUL_DOMAINS` | `agencia-web.onrender.com` *(sin https://)* |
| `AGENCY_COMMISSION_PERCENT` | `10` |
| `ZELLE_ENABLED` | `true` |
| `PAGO_MOVIL_ENABLED` | `true` |

### Generar `APP_KEY` en tu PC

```powershell
cd C:\Users\Dell\agencia-modelaje\backend
php artisan key:generate --show
```

Copia el resultado `base64:...` y pégalo en `APP_KEY` en Render.

5. **Create Web Service** y espera el deploy (varios minutos la primera vez).  
6. Cuando termine, copia la URL pública, ej.:  
   `https://agencia-api.onrender.com`  
7. Prueba en el navegador: `https://agencia-api.onrender.com/up`  
   Debe responder OK / JSON de health.

---

## Paso 3 — Frontend (React)

1. **New +** → **Static Site**  
2. Repo: **AgenciaModel**  
3. Configura:

| Campo | Valor |
|--------|--------|
| Name | `agencia-web` |
| Root Directory | `frontend` |
| Build Command | `npm ci && npm run build` |
| Publish Directory | `dist` |

4. **Environment** (variables de **build** — importantes):

| Key | Value |
|-----|--------|
| `VITE_API_URL` | `https://agencia-api.onrender.com/api/v1` |
| `VITE_API_ORIGIN` | `https://agencia-api.onrender.com` |

> Sustituye por la URL real de tu API del Paso 2.

5. **Create Static Site**  
6. Copia la URL, ej.: `https://agencia-web.onrender.com`

---

## Paso 4 — Cruzar URLs (CORS / login)

Vuelve al servicio **agencia-api** → Environment y actualiza:

| Key | Value |
|-----|--------|
| `APP_URL` | `https://agencia-api.onrender.com` |
| `FRONTEND_URL` | `https://agencia-web.onrender.com` |
| `SANCTUM_STATEFUL_DOMAINS` | `agencia-web.onrender.com` |

Guarda → Render hace **redeploy** automático del API.

Si cambiaste `VITE_*` después del primer build del front, en **agencia-web** pulsa **Manual Deploy → Clear build cache & deploy**.

---

## Paso 5 — Datos demo (seed)

En el servicio **agencia-api** → pestaña **Shell** (si está disponible en tu plan) o desde tu PC con la URL de la DB:

Opción más fácil en Render (Shell del servicio):

```bash
php artisan db:seed --force
```

Usuarios demo:

| Rol | Email | Password |
|-----|--------|----------|
| Cliente | `cliente@agencia.com` | `password123` |
| Modelo | `modelo@agencia.com` | `password123` |
| Admin | `francismar.sbr@gmail.com` | `Emma2407` |

Tu jefe también puede **Registrarse** como cliente.

---

## Paso 6 — Qué enviarle a tu jefe

```
Demo Agencia de Modelaje
👉 https://agencia-web.onrender.com

Opción A: Regístrate como Cliente
Opción B: cliente@agencia.com / password123

Nota: en plan free el primer acceso puede tardar ~1 min si el servicio estaba dormido.
```

---

## Checklist rápido

- [ ] Postgres creado  
- [ ] API Docker desplegada y `/up` responde  
- [ ] Front con `VITE_API_URL` apuntando a la API  
- [ ] `FRONTEND_URL` + `SANCTUM_STATEFUL_DOMAINS` correctos  
- [ ] `db:seed` ejecutado  
- [ ] Login de prueba desde el navegador  

---

## Problemas frecuentes

| Síntoma | Qué revisar |
|---------|-------------|
| Build API falla | Logs del Docker; debe existir `backend/Dockerfile` en el repo (haz push si aún no) |
| 500 en API | Falta `APP_KEY` o `DB_URL` mal pegada |
| Login / CORS | `FRONTEND_URL` debe ser exactamente la URL del Static Site |
| Front llama a localhost | No pusiste `VITE_API_URL` antes del build → redeploy con clear cache |
| Muy lento la 1.ª vez | Normal en Free (cold start) |
| Video / WebSockets | En Render demo usamos `BROADCAST_CONNECTION=log`; el resto del sistema sí funciona |

---

## Después de subir el Dockerfile

Si aún no está en GitHub, en tu PC:

```powershell
cd C:\Users\Dell\agencia-modelaje
git add backend/Dockerfile backend/docker RAILWAY.md RENDER.md README.md
git commit -m "Add Render Docker deploy for Laravel API"
git push
```

Luego en Render → **Manual Deploy** del API.
