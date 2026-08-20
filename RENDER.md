# Deploy en Render — guía paso a paso

Repo: **https://github.com/francismarsbr-sbr/AgenciaModel**

---

## Opción recomendada: Blueprint (casi automático)

El archivo `render.yaml` ya configura Postgres + API + Frontend.

### Tú solo haces esto

**Importante (plan free):** Render solo permite **1 base de datos gratuita**.  
Si ya tienes una Postgres free, **no crees otra**. Usa esa y pega su URL.

1. En Render → **Databases**: abre tu Postgres free → copia **External Database URL**  
   (empieza por `postgresql://...`)
2. Si el Blueprint anterior dejó servicios a medias (`agencia-api`, `agencia-web`), **bórralos** y vuelve a aplicar
3. https://dashboard.render.com/blueprints/new → repo **AgenciaModel**
4. Al aplicar, te pedirá `DB_URL` y `DATABASE_URL` → pega **la misma** URL de Postgres en ambas
5. **Apply**

Cuando termine:

1. Servicio **agencia-api** → **Shell** → `php artisan migrate --force && php artisan db:seed --force`
2. Abre **https://agencia-web.onrender.com**
3. Login: `cliente@agencia.com` / `password123`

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
