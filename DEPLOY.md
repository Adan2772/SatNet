# Desplegar SATNET en HostGator (hosting compartido, sin SSH)

Guía basada en el despliegue real de `satnetags.in` en cuenta cPanel `adanrodr` (servidor `mx50.hostgator.mx`). Incluye los tropiezos reales y cómo se resolvieron.

Los paquetes listos para subir están en `C:\Users\Adan Rodriguez\Desktop\SATNET-deploy\`:
- `satnet-app.tar.gz` → el código de la aplicación (todo excepto lo público). Ya trae `vendor/` (`composer install --no-dev`) y el `.env` de producción completo.
- `public_html-contenido.tar.gz` → lo que va directo a `public_html`.

**No necesitas Composer ni Node en el servidor** — ya vienen compilados.

---

## 0. Verificaciones previas en cPanel

1. **Versión de PHP**: cPanel → *MultiPHP Manager*. SATNET (Laravel 13 + Symfony 8.x) necesita **PHP 8.4** como mínimo real, aunque `composer.json` diga `^8.3` — las dependencias internas de Symfony exigen `>= 8.4.1`. Si solo tienes 8.3 disponible, pide a soporte de HostGator que habilite 8.4 (gratis, cambio de configuración).
2. **Extensiones PHP**: en "Options" del dominio, activa: `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `ctype`, `curl`, `fileinfo`, `bcmath`, `gd`.
3. **MySQL Databases**: confirma que la sección existe.

---

## 1. Crear la base de datos MySQL

cPanel → *MySQL® Databases*:
1. Crea la base (cPanel antepone tu prefijo de cuenta automáticamente, ej. `adanrodr_satnetin`).
2. cPanel → *MySQL® Databases* → sección **"MySQL Users" → Add New User** (esto NO se hace desde phpMyAdmin). Genera una contraseña fuerte con el botón integrado.
3. Sección **"Add User to Database"**: asocia el usuario a la base con **ALL PRIVILEGES**.
4. Anota nombre de base, usuario y contraseña completos (con prefijo).

---

## 2. Subir el código de la app (fuera de `public_html`)

1. File Manager → raíz de la cuenta (`/home1/tuusuario/`, donde también está `public_html`).
2. Crea una carpeta llamada **`satnet`** al mismo nivel que `public_html` (NO dentro).
3. Sube `satnet-app.tar.gz` ahí, *Extract*, borra el `.tar.gz`.
4. Verifica: `/satnet/app`, `/satnet/vendor`, `/satnet/.env`, etc. — sin subcarpeta extra.

---

## 3. Subir el contenido público a `public_html`

1. Sube `public_html-contenido.tar.gz` a `public_html`, *Extract*, borra el `.tar.gz`.
2. Deberías quedar con `public_html/index.php`, `public_html/build/`, `public_html/images/`, `public_html/.htaccess`, `public_html/deploy.php`.

> **cPanel a veces NO extrae archivos ocultos** (los que empiezan con punto, como `.htaccess`). Activa "Show Hidden Files (dotfiles)" en Settings de File Manager y confirma que `.htaccess` existe. Si no está, créalo a mano — el contenido está en la sección 6.1 más abajo.

El `index.php` ya viene editado para apuntar a `../satnet/vendor` y `../satnet/bootstrap`.

---

## 4. `.env` de producción

Ya viene completo dentro del paquete: `APP_URL`, credenciales de MySQL, correo SMTP y `APP_KEY`. Normalmente no hay que tocarlo.

---

## 5. Permisos de carpetas

En `/satnet/`, permisos **755** (recursivo) en `storage/` y `bootstrap/cache/`.

---

## 6. El `.htaccess` de Laravel puede "romper" tu versión de PHP

Esto pasó en el despliegue real: al subir el `.htaccess` de Laravel a `public_html`, se sobrescribió la línea que MultiPHP Manager inserta ahí mismo para fijar la versión de PHP del dominio (`AddHandler ... ea-php84`). El sitio seguía funcionando pero con la versión de PHP **por defecto del servidor** (más vieja), causando el error *"Composer detected issues in your platform"*.

**Solución**: después de subir el `.htaccess`, ve de nuevo a MultiPHP Manager, selecciona tu dominio, vuelve a aplicar la versión 8.4 (aunque ya diga que está en 8.4) — esto reinserta la línea del handler en el `.htaccess` actual.

### 6.1 Contenido de referencia de `.htaccess` (Laravel puro, sin el handler de PHP)

```apache
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    RewriteCond %{HTTP:x-xsrf-token} .
    RewriteRule .* - [E=HTTP_X_XSRF_TOKEN:%{HTTP:X-XSRF-Token}]

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>
```

---

## 7. El manifest de Vite necesita existir también dentro de `satnet/`

Laravel busca el manifest de assets compilados en `satnet/public/build/manifest.json` (ruta física relativa a la app), no en `public_html`. Como `public/` se sube por separado a `public_html`, esa ruta queda vacía y da `ViteManifestNotFoundException`.

**Solución**: en File Manager, dentro de `/satnet/`, crea las carpetas `public/build/` y copia ahí el archivo `manifest.json` que está en `public_html/build/manifest.json` (Copy → pega la ruta `/home1/tuusuario/satnet/public/build/`). Solo hace falta ese archivo, no los `.js`/`.css` (esos sí se sirven desde `public_html/build/`).

> Ojo con el destino exacto: si tu cuenta tiene una carpeta parecida al nombre del dominio (ej. `satnetags.in`) junto a `public_html` y `satnet`, asegúrate de pegar dentro de **`satnet`**, no ahí.

---

## 8. Ejecutar migraciones y crear el primer usuario (sin SSH)

`public_html/deploy.php` es un script temporal protegido con un token que corre comandos puntuales vía navegador, detectando automáticamente el binario de PHP 8.4 correcto del servidor (necesario porque `PHP_BINARY` a veces apunta a una versión distinta a la que sirve la web).

Comandos disponibles (`?token=...&cmd=...`):
- `migrate` — corre `php artisan migrate --force`.
- `key-check` — corre `php artisan about` (diagnóstico general).
- `cache-clear` / `optimize` — limpia/optimiza cachés.
- `php-info` — muestra qué versión de PHP se está usando realmente.
- `log-tail` — muestra las últimas 120 líneas de `storage/logs/laravel.log`.
- `diag` — verifica si el manifest de Vite existe en las rutas esperadas.
- `crear-admin&nombre=...&correo=...&clave=...` — crea o actualiza un usuario del panel (clave mínimo 8 caracteres).

Nota: **`storage-link` no es necesario en SATNET** — no usa el disco público de Laravel.

**El token de esta instalación es**: `5b6904a62472031f57cec8026e4edc04655a5387` (cámbialo si vuelves a generar el script).

**Importante — borra `public_html/deploy.php` y `public_html/_crear_admin_cli.php` en cuanto termines.** Mientras existan, cualquiera con el link podría re-ejecutar comandos o crear usuarios.

---

## 9. Cron Job para el scheduler

SATNET depende de `php artisan schedule:run` para los recordatorios diarios y el resumen semanal.

cPanel → *Cron Jobs* → cada minuto (`* * * * *`):
```
/usr/local/bin/ea-php84 /home1/tuusuario/satnet/artisan schedule:run >> /dev/null 2>&1
```
Confirma la ruta exacta del binario en la misma pantalla de Cron Jobs (cPanel suele listarla).

---

## 10. HTTPS

cPanel → *SSL/TLS Status* o *Let's Encrypt™ SSL* → activa el certificado gratuito del dominio.

---

## 11. Prueba final

- `https://tudominio` → pantalla de login.
- Inicia sesión, revisa el dashboard, registra un pago de prueba y confirma que el PDF/correo salen bien.
- Confirma que borraste `deploy.php` y `_crear_admin_cli.php`.

---

## Notas para futuras actualizaciones

Cuando haya cambios de código y quieras subir una nueva versión, dime y preparo un paquete actualizado (con `composer install --no-dev` y `npm run build` ya hechos, y el manifest de Vite ya copiado en ambos lados) para que solo subas y extraigas — recordando volver a aplicar la versión de PHP en MultiPHP Manager si reemplazas el `.htaccess`.

---

## Uso en el teléfono: HTTPS obligatorio

Desde el rediseño para celular, varias funciones **solo trabajan si el sitio abre con `https://`** (el candado en la barra del navegador). Con `http://` la plataforma sigue funcionando, pero estas opciones se esconden o quedan desactivadas:

| Función | Sin HTTPS |
|---|---|
| Instalar SATNET como app (icono en la pantalla del teléfono) | No aparece el botón "Instalar" |
| Compartir el PDF del recibo directo a WhatsApp | Solo descarga el PDF |
| "Usar mi ubicación actual" en la ficha de la antena | El botón queda desactivado |
| Aviso amable de "No hay conexión" | Sale el error normal del navegador |

**Cómo activarlo en HostGator:** cPanel → *SSL/TLS Status* → selecciona el dominio → **Run AutoSSL** (gratis). Cuando el candado aparezca, pon `APP_URL=https://tudominio` en el `.env` de producción.

### Archivos públicos nuevos

Además de `build/` e `images/`, ahora `public_html` debe llevar estos archivos (están en `public/` del proyecto):

- `manifest.webmanifest` — nombre, colores e icono de la app instalable.
- `sw.js` — service worker; **tiene que quedar en la raíz** de `public_html`, no en una subcarpeta.
- `offline.html` — pantalla de "No hay conexión".
- `images/app-icon-192.png` e `images/app-icon-512.png` — iconos de la app.

Las tipografías ya no se descargan de Google: vienen dentro de `build/` al correr `npm run build`.

---

## Cambio de correo a usuario + PIN (al actualizar producción)

Esta versión trae una migración nueva (`agregar_usuario_y_pin_a_users`). Después de subir el código, corre **`deploy.php?token=...&cmd=migrate`** como en la sección 8.

- Cada cuenta existente recibe como **usuario** lo que va antes de la `@` de su correo (ej. `adanrodriguezsilva@gmail.com` → `adanrodriguezsilva`). Si dos se repiten, a la segunda se le agrega un número.
- **Nadie se queda fuera:** en el login, tocar *"¿Todavía no tienes PIN? Entra con tu contraseña anterior"* y escribir el usuario y la contraseña de siempre.
- Ya adentro: **Más → Usuarios → Editar** y poner un PIN de 4 números a cada cuenta. Puedes cambiar también el usuario por uno más corto (ej. `adan`).
- El correo de los usuarios ahora es opcional; solo quienes lo tengan reciben el resumen semanal.

---

## Cobro por meses (al actualizar producción)

Esta versión trae la migración `cobrar_por_meses`. Después de subir el código, corre **`deploy.php?token=...&cmd=migrate`** y luego **`cmd=cache-clear`**.

- A cada pago que ya existía se le asigna el mes que cubrió, contando hacia atrás desde el próximo pago de cada cliente.
- A los clientes que ya estaban dados de baja se les toma como inicio de la suspensión la última vez que se modificó su registro. Los meses desde ese día no se les cobran.
- Haz un respaldo de la base en phpMyAdmin (*Exportar*) antes de migrar.

---

## Paquetes de actualización: no incluir `public/.htaccess`

Al actualizar el subdominio con un `.zip` que se extrae encima de `satnet-app/`, el paquete **no debe traer `public/.htaccess`**. Si lo trae, reemplaza el del servidor y se pierde la línea que MultiPHP Manager agrega para usar PHP 8.4: todas las páginas PHP responden error 500 sin mensaje (las imágenes sí cargan). Pasó el 28/12/2026.

Si vuelve a pasar: cPanel → *MultiPHP Manager* → marca el subdominio → **PHP 8.4** → *Apply* (aunque ya diga 8.4).

Tampoco deben ir `.env` (contraseñas de producción) ni `storage/`. `vendor/` solo hace falta si cambió `composer.lock`.

---

## Recordatorios por WhatsApp (al actualizar producción)

Esta versión trae la migración `create_avisos_whatsapp_table` (solo crea una tabla nueva, no cambia datos). Después de extraer el paquete, corre `deploy.php?token=...&cmd=migrate` y `cmd=cache-clear`, y borra `deploy.php`.

## Tarjeta de bienvenida (al actualizar producción)

Esta versión trae la migración `create_ajustes_table` (solo crea una tabla nueva, no cambia datos). Después de extraer el paquete, corre `deploy.php?token=...&cmd=migrate` **antes** de borrar `deploy.php`, luego `cmd=cache-clear`. Sin esa migración, la ficha del cliente da error 500. La imagen necesita la extensión GD de PHP con FreeType; `cmd=php-info` muestra si está.

## Usuario y contraseña de las antenas (al actualizar producción)

Esta versión trae la migración `agregar_acceso_a_enlaces` (agrega dos columnas vacías a `enlaces`, no cambia datos). Corre `cmd=migrate` **antes** de borrar `deploy.php`, luego `cmd=cache-clear`. Las contraseñas de las antenas se cifran con `APP_KEY`: no cambies esa clave en el `.env` de producción, o ya no se podrán leer.
