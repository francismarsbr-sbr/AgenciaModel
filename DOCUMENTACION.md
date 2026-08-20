# Agencia de Modelaje — Sistema Web

Plataforma full-stack para gestión de una agencia de modelaje con **React** (frontend), **Laravel** (backend API) y **PostgreSQL** (base de datos).

---

## Estructura del proyecto

```
agencia-modelaje/
├── backend/                    # Laravel 12 API REST
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── CategoriaController.php
│   │   │   │   ├── ModeloController.php
│   │   │   │   ├── ReservaController.php
│   │   │   │   ├── ServicioController.php
│   │   │   │   └── WalletController.php
│   │   │   └── Middleware/
│   │   │       └── EnsureUserHasRole.php
│   │   └── Models/
│   │       ├── User.php
│   │       ├── Rol.php
│   │       ├── Permiso.php
│   │       ├── Direccion.php
│   │       ├── Wallet.php
│   │       ├── Categoria.php
│   │       ├── Perfil.php
│   │       ├── Disponibilidad.php
│   │       ├── Servicio.php
│   │       ├── Reserva.php
│   │       └── Historial.php
│   ├── database/
│   │   ├── migrations/
│   │   │   ├── 0001_01_01_000000_create_users_table.php
│   │   │   └── 2024_01_01_000001_create_agencia_core_tables.php
│   │   └── seeders/
│   │       └── DatabaseSeeder.php
│   └── routes/
│       └── api.php
├── frontend/                   # React 19 + TypeScript + Vite
│   └── src/
│       ├── components/         # Layout, navegación
│       ├── context/            # AuthContext (JWT Sanctum)
│       ├── pages/              # Home, Login, Modelos, Reservas...
│       └── services/           # Cliente Axios API
├── docker-compose.yml          # PostgreSQL 16
└── DOCUMENTACION.md            # Este archivo
```

---

## Requisitos

| Componente   | Versión mínima |
|-------------|----------------|
| PHP         | 8.2+           |
| Composer    | 2.x            |
| Node.js     | 18+            |
| PostgreSQL  | 14+            |
| Docker      | (opcional)     |

Extensiones PHP requeridas: `pdo_pgsql`, `pgsql`, `openssl`, `mbstring`, `tokenizer`.

---

## Instalación rápida

### 1. Base de datos PostgreSQL

**Opción A — Docker (recomendado):**
```bash
cd agencia-modelaje
docker compose up -d
```

**Opción B — PostgreSQL instalado localmente:**
```sql
CREATE DATABASE agencia_modelaje;
CREATE USER postgres WITH PASSWORD 'secret';
GRANT ALL PRIVILEGES ON DATABASE agencia_modelaje TO postgres;
```

### 2. Backend Laravel

```bash
cd backend
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

El API quedará en `http://localhost:8000`.

### 3. Frontend React

```bash
cd frontend
npm install
npm run dev
```

La app quedará en `http://localhost:5173`.

---

## Usuarios de prueba (seeder)

| Rol     | Email               | Contraseña   |
|---------|---------------------|--------------|
| Admin   | admin@agencia.com   | password123  |
| Modelo  | modelo@agencia.com  | password123  |
| Cliente | cliente@agencia.com | password123  |

---

## Modelo Entidad-Relación (MER)

Basado en el diagrama que proporcionaste, con los siguientes **ajustes técnicos**:

### Ajustes realizados respecto al MER original

| Cambio | Motivo |
|--------|--------|
| `id_rol` → `rol_id` en USUARIO | Convención Laravel/Eloquent |
| `paises` → `pais`, `ciudad/edo` → `ciudad_estado` | Nombres de columna válidos en SQL |
| `wallet` (atributo) → `wallet_address` | Evitar conflicto con entidad WALLET |
| `dias_de_semana` → `dias_semana` (JSON) | Un registro puede cubrir varios días |
| PERMISOS: relación N:M con ROL vía tabla `permiso_rol` | El MER mostraba `id_permisos` ambiguo; se normalizó como pivote |
| RESERVA incluye `servicio_id` y `precio_total` | Conectar reserva con servicio y monto |
| HISTORIAL incluye `wallet_id` y `reserva_id` | Trazabilidad financiera completa |
| PERFIL incluye `portafolio_url` | Del atributo portafolio/img_video del MER |
| Subtipos Modelo/Cliente/Admin | Implementados como roles (RBAC), no herencia STI |

### Diagrama lógico

```
USUARIO ──1:1── ROL ──N:M── PERMISOS
   │
   ├──1:1── DIRECCION
   ├──1:1── WALLET ──1:N── HISTORIAL
   │
   └── (si rol=modelo)
         ├──1:1── PERFIL ──N:1── CATEGORIA
         └──1:N── DISPONIBILIDAD

CLIENTE + MODELO ──N:M── RESERVA ──N:1── SERVICIO
                              └── genera ── HISTORIAL
```

### Tablas PostgreSQL

#### `roles`
| Columna | Tipo | Descripción |
|---------|------|-------------|
| id | BIGSERIAL PK | |
| nombre | VARCHAR | Modelo, Cliente, Administrador |
| slug | VARCHAR UNIQUE | modelo, cliente, admin |

#### `users`
| Columna | Tipo | Descripción |
|---------|------|-------------|
| id | BIGSERIAL PK | |
| nombre | VARCHAR | |
| apellido | VARCHAR | |
| email | VARCHAR UNIQUE | |
| password | VARCHAR | Hash bcrypt |
| fecha_nacimiento | DATE | |
| estatus | ENUM | activo, inactivo, suspendido |
| rol_id | FK → roles | |

#### `permisos` + `permiso_rol`
Control de acceso granular por rol.

#### `direcciones`
| Columna | Tipo | Descripción |
|---------|------|-------------|
| usuario_id | FK UNIQUE | 1:1 con user |
| pais | VARCHAR | |
| ciudad_estado | VARCHAR | |
| zona_cobertura | VARCHAR | |

#### `wallets`
| Columna | Tipo | Descripción |
|---------|------|-------------|
| usuario_id | FK UNIQUE | |
| balance | DECIMAL(12,2) | Ledger principal USD (ACID) |
| currency | VARCHAR(10) | Moneda base (USD) |
| balance_fiat | DECIMAL(14,2) | Legacy sincronizado con `balance` |
| binance_crypto | DECIMAL(18,8) | Legacy sincronizado con `balance_usdt` |
| balance_usdt | DECIMAL(18,8) | Saldo USDT |
| balance_held | DECIMAL(12,2) | Fondos en escrow / retención |
| wallet_address | VARCHAR | Dirección blockchain |

#### `wallet_transactions` (ledger)
| Columna | Tipo | Descripción |
|---------|------|-------------|
| wallet_id, user_id | FK | |
| type | ENUM | deposit, payment, refund, escrow_hold, escrow_release, withdrawal, transfer_in, transfer_out |
| amount | DECIMAL(12,2) | |
| gateway | VARCHAR | stripe, paypal, crypto, zelle, pago_movil, internal |
| reference_id | VARCHAR UNIQUE(gateway+ref) | Idempotencia webhooks |
| status | ENUM | pending, completed, failed, cancelled |
| related_* | morph | reserva / reporte manual |
| balance_before / balance_after | DECIMAL | Auditoría |

#### `manual_payment_reports` (Zelle / Pago Móvil VE)
| Columna | Tipo | Descripción |
|---------|------|-------------|
| method | ENUM | zelle, pago_movil |
| reference_number | UNIQUE por method | Ref bancaria / confirmación |
| status | ENUM | pending, approved, rejected |
| reviewed_by | FK nullable | Admin que aprueba |

---

## Wallet y pasarelas de pago

Arquitectura:

- **`WalletService`**: operaciones ACID con `DB::transaction` + `lockForUpdate` (evita race conditions).
- **Strategy Pattern**: `PaymentGatewayInterface` + adapters Stripe, PayPal, Crypto, Zelle, Pago Móvil.
- **Webhooks**: `POST /api/v1/webhooks/{stripe|paypal|crypto}` — verifican firma y acreditan vía `WalletService`.
- **Manuales**: usuario reporta Zelle/Pago Móvil → admin aprueba → depósito.

### Endpoints wallet

| Método | Ruta | Descripción |
|--------|------|-------------|
| GET | `/wallet` | Saldo + últimas transacciones |
| GET | `/wallet/historial` | Ledger paginado |
| GET | `/wallet/gateways` | Pasarelas habilitadas + datos Zelle/Pago Móvil |
| POST | `/wallet/deposits` | Inicia recarga (`gateway`, `amount`) |
| POST | `/wallet/deposits/manual` | Reporta Zelle o Pago Móvil |
| GET | `/wallet/deposits/manual` | Mis reportes |
| POST | `/wallet/pagar/{reserva}` | Alias: fondea escrow (mismo flujo que bookings/from-reserva) |
| POST | `/webhooks/stripe` | Webhook Stripe |
| POST | `/webhooks/paypal` | Webhook PayPal |
| POST | `/webhooks/crypto` | Webhook crypto |
| GET | `/admin/manual-payments` | Cola admin |
| POST | `/admin/manual-payments/{id}/approve` | Acredita fondos |
| POST | `/admin/manual-payments/{id}/reject` | Rechaza reporte |

## Escrow / Bookings (marketplace)

Flujo tipo Uber/Airbnb:

1. Cliente crea reserva → modelo confirma disponibilidad.
2. Cliente **retiene** fondos (`escrow_hold`) — el dinero NO va a la modelo.
3. Modelo **acepta** booking → se genera OTP de 6 dígitos (solo visible al cliente).
4. En la cita, modelo ingresa el OTP → `completed` + `escrow_release` (neto comisión agencia).
5. Rechazo / expiración / cancelación → `releaseHold` (fondos vuelven al cliente).
6. Disputa → admin resuelve `refund_client` o `release_model`.

| Método | Ruta | Quién |
|--------|------|-------|
| POST | `/bookings/from-reserva/{reserva}` | Cliente fondea escrow |
| POST | `/bookings/{id}/accept` | Modelo acepta + OTP |
| POST | `/bookings/{id}/verify` | Modelo valida OTP |
| POST | `/bookings/{id}/cancel` | Cliente/modelo (requested) |
| POST | `/bookings/{id}/dispute` | Cliente o modelo |
| POST | `/admin/bookings/{id}/resolve` | Solo admin en disputa |

Comando: `php artisan bookings:expire` (también en scheduler cada 5 min).

Config: `AGENCY_COMMISSION_PERCENT`, `AGENCY_WALLET_USER_ID`, `BOOKING_REQUEST_TTL_MINUTES`.

## Videollamadas privadas (WebRTC + Reverb — gratis)

Stack demo **sin costos de terceros**:
- **Señalización / eventos:** Laravel Reverb (WebSockets self-hosted)
- **Media:** WebRTC peer-to-peer nativo (STUN público de Google)
- **Cobro:** `VideoBillingService` + wallet (prepago hold + minuto + propinas)

### Flujo
1. Cliente crea sesión (`POST /video-sessions`) con `model_id`
2. Al **iniciar**: se retienen N minutos (`escrow_hold`)
3. Cada minuto: `minute_charge` (liberación a modelo − comisión). Si no hay saldo → `session.force_ended`
4. Propinas y emojis llegan por canal privado `video-session.{id}`
5. WebRTC: `offer` / `answer` / `ice-candidate` vía el mismo canal

### Endpoints
| Método | Ruta | Uso |
|--------|------|-----|
| POST | `/video-sessions` | Crear sesión |
| POST | `/video-sessions/{id}/start` | Retener prepago e ir en vivo |
| POST | `/video-sessions/{id}/tip` | Propina |
| POST | `/video-sessions/{id}/react` | Emoji |
| POST | `/video-sessions/{id}/signal` | Señal WebRTC |
| POST | `/video-sessions/{id}/heartbeat` | Cobro (demo sin scheduler) |
| POST | `/video-sessions/{id}/end` | Colgar + liberar hold restante |

### Cómo levantar la demo
```bash
# Terminal 1 — API
php artisan serve

# Terminal 2 — WebSockets gratis
php artisan reverb:start

# Terminal 3 — (opcional) cobros por minuto + expire bookings
php artisan schedule:work

# Terminal 4 — React
cd frontend && npm run dev
```

Frontend: `/video` y botón **Videollamada privada** en ficha de modelo.  
Env: `REVERB_*` / `VITE_REVERB_*` y `VIDEO_*` (ver `.env.example`).

Variables de entorno: ver `backend/.env.example` (bloque Wallet / Pasarelas).

#### `categorias`
Fashion, Comercial, Fitness, Plus Size, etc.

#### `perfiles` (solo modelos)
| Columna | Tipo | Descripción |
|---------|------|-------------|
| usuario_id | FK UNIQUE | |
| categoria_id | FK | |
| medidas | VARCHAR | ej. 86-60-90 |
| color_ojos, color_cabello, etnia, estilo | VARCHAR | |
| idiomas | JSON | Array de idiomas |
| portafolio_url | TEXT | URL de portafolio |

#### `disponibilidades`
| Columna | Tipo | Descripción |
|---------|------|-------------|
| modelo_id | FK → users | |
| dias_semana | JSON | lunes, martes... |
| hora_inicio, hora_fin | TIME | |
| activo | BOOLEAN | |

#### `servicios`
| Columna | Tipo | Descripción |
|---------|------|-------------|
| descripcion | VARCHAR | |
| precio_base | DECIMAL(12,2) | |
| duracion_minutos | INTEGER | |
| categoria_id | FK nullable | |

#### `reservas`
| Columna | Tipo | Descripción |
|---------|------|-------------|
| modelo_id | FK → users | |
| cliente_id | FK → users | |
| servicio_id | FK | |
| disponibilidad_id | FK nullable | |
| programado_en | TIMESTAMP | |
| estatus | ENUM | pendiente, confirmada, completada, cancelada |
| precio_total | DECIMAL(12,2) | |

#### `historiales`
| Columna | Tipo | Descripción |
|---------|------|-------------|
| usuario_id | FK | Receptor |
| sender_id | FK nullable | Emisor |
| wallet_id | FK nullable | |
| reserva_id | FK nullable | |
| cantidad | DECIMAL(18,8) | |
| tipo | ENUM | USD, USDT, BTC |
| estatus | ENUM | pendiente, completado, fallido, reembolsado |
| referencia | VARCHAR | ID transacción externa |

---

## API REST — Endpoints

Base URL: `http://localhost:8000/api/v1`

### Públicos (sin autenticación)

| Método | Ruta | Descripción |
|--------|------|-------------|
| POST | `/register` | Registro (modelo o cliente) |
| POST | `/login` | Inicio de sesión → token Bearer |
| GET | `/modelos` | Listado de modelos (filtros: categoria_id, zona) |
| GET | `/modelos/{id}` | Detalle de modelo |
| GET | `/categorias` | Listado de categorías |
| GET | `/servicios` | Servicios activos |

### Protegidos (Header: `Authorization: Bearer {token}`)

| Método | Ruta | Rol | Descripción |
|--------|------|-----|-------------|
| POST | `/logout` | Todos | Cerrar sesión |
| GET | `/me` | Todos | Usuario autenticado |
| PUT | `/perfil` | Modelo | Actualizar perfil profesional |
| POST | `/disponibilidades` | Modelo | Agregar horario |
| DELETE | `/disponibilidades/{id}` | Modelo | Eliminar horario |
| GET | `/reservas` | Todos | Reservas (filtradas por rol) |
| POST | `/reservas` | Cliente/Admin | Crear reserva |
| PATCH | `/reservas/{id}/estatus` | Modelo/Admin | Cambiar estatus |
| GET | `/wallet` | Todos | Ver wallet |
| GET | `/wallet/historial` | Todos | Ledger de transacciones |
| GET | `/wallet/gateways` | Todos | Pasarelas y datos de pago |
| POST | `/wallet/deposits` | Todos | Iniciar recarga |
| POST | `/wallet/deposits/manual` | Todos | Reportar Zelle / Pago Móvil |
| POST | `/wallet/pagar/{reserva}` | Cliente | Pagar reserva confirmada |

### Ejemplo — Login

```bash
curl -X POST http://localhost:8000/api/v1/login \
  -H "Content-Type: application/json" \
  -d '{"email":"cliente@agencia.com","password":"password123"}'
```

Respuesta:
```json
{
  "message": "Inicio de sesión exitoso",
  "user": { "id": 3, "nombre": "Carlos", "rol": { "slug": "cliente" } },
  "token": "1|abc123..."
}
```

### Ejemplo — Crear reserva

```bash
curl -X POST http://localhost:8000/api/v1/reservas \
  -H "Authorization: Bearer {token}" \
  -H "Content-Type: application/json" \
  -d '{
    "modelo_id": 2,
    "servicio_id": 1,
    "programado_en": "2026-09-01 10:00:00",
    "notas": "Sesión en estudio"
  }'
```

---

## Frontend React — Páginas

| Ruta | Componente | Descripción |
|------|-----------|-------------|
| `/` | Home | Landing page |
| `/login` | Login | Autenticación |
| `/register` | Register | Registro modelo/cliente |
| `/modelos` | Modelos | Catálogo con filtro por categoría |
| `/modelos/:id` | ModeloDetalle | Perfil + formulario de reserva |
| `/servicios` | Servicios | Listado de servicios y precios |
| `/reservas` | Reservas | Reservas del usuario (confirmar/cancelar) |
| `/dashboard` | Dashboard | Cuenta, wallet, editar perfil (modelo) |

---

## Roles y permisos

| Permiso | Admin | Modelo | Cliente |
|---------|:-----:|:------:|:-------:|
| gestionar_usuarios | ✓ | | |
| gestionar_reservas | ✓ | | |
| gestionar_portafolio | ✓ | ✓ | |
| ver_wallet | ✓ | ✓ | ✓ |
| crear_reservas | | | ✓ |

---

## Variables de entorno

### Backend (`backend/.env`)

```env
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=agencia_modelaje
DB_USERNAME=postgres
DB_PASSWORD=secret

SANCTUM_STATEFUL_DOMAINS=localhost,localhost:5173
```

### Frontend (`frontend/.env`)

```env
VITE_API_URL=http://localhost:8000/api/v1
```

---

## Comandos útiles

```bash
# Backend
php artisan migrate:fresh --seed   # Recrear BD con datos demo
php artisan route:list --path=api  # Ver rutas API
php artisan tinker                 # Consola interactiva

# Frontend
npm run dev      # Servidor desarrollo
npm run build    # Build producción
```

---

## Próximos pasos sugeridos

1. **Pagos reales**: Integrar Binance Pay o Stripe para procesar transacciones en HISTORIAL.
2. **Upload de portafolio**: Almacenamiento S3/local para fotos y videos de modelos.
3. **Notificaciones**: Email/push al confirmar o cancelar reservas.
4. **Panel Admin**: CRUD completo de usuarios, servicios y reportes financieros.
5. **Calendario visual**: Componente de calendario para disponibilidad y reservas.

---

## Stack tecnológico

- **Frontend**: React 19, TypeScript, Vite, React Router, Axios
- **Backend**: Laravel 12, Sanctum (API tokens), Eloquent ORM
- **Base de datos**: PostgreSQL 16
- **Autenticación**: Laravel Sanctum (Bearer tokens)
