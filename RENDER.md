# Deploy en Render — guía paso a paso

Repo: **https://github.com/francismarsbr-sbr/AgenciaModel**

---

## Opción recomendada: Blueprint (casi automático)

El archivo `render.yaml` ya configura Postgres + API + Frontend.

### Tú solo haces esto

1. Entra a https://dashboard.render.com (login con GitHub)
2. **Blueprints** → **New Blueprint Instance**  
   https://dashboard.render.com/blueprints/new
3. Elige el repo **AgenciaModel**
4. Nombre: `agencia-modelaje`
5. Si pide `APP_KEY`, pega el valor que te dé el asistente (o genera con `php artisan key:generate --show`)
6. Pulsa **Apply**

Cuando termine:

1. Servicio **agencia-api** → **Shell** → `php artisan db:seed --force`
2. Abre **https://agencia-web.onrender.com**
3. Login demo: `cliente@agencia.com` / `password123`

### Link para tu jefe

```
https://agencia-web.onrender.com
Regístrate como Cliente
o: cliente@agencia.com / password123
```

En plan Free el primer acceso puede tardar ~1 min.

---

## ¿Por qué no lo configuro yo al 100%?

Render exige **tu login de GitHub/billing**. No puedo entrar a tu cuenta.  
Sí dejé toda la config en `render.yaml` para que solo pulses **Apply**.

---

## Si algo falla

| Problema | Solución |
|----------|----------|
| Nombre de servicio ocupado | Cambia el name en el Apply o borra el servicio viejo |
| Build Docker falla | Revisa logs de `agencia-api` |
| Front sin API | Clear cache & redeploy de `agencia-web` |
| No hay Shell | Avísame; te doy otra forma de seed |

Detalle manual (crear servicios a mano) quedó documentado en commits anteriores si lo necesitas; prioriza el Blueprint.
