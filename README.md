# SATNET

Plataforma web para que proveedores pequeños y medianos de internet controlen clientes, planes y cobros: tolerancia de pago automática, recordatorios y recibos que se envían solos.

Construida en PHP 8.4 + Laravel 13, MySQL/SQLite, Tailwind CSS 4.

## Poner en marcha el proyecto

```bash
composer install
npm install && npm run build   # o `npm run dev` mientras se desarrolla
cp .env.example .env           # si no existe ya
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Esto crea una base de datos SQLite local (`database/database.sqlite`) con datos de ejemplo: 3 ofertas de internet y 6 clientes con distintos estados de cobro.

**Acceso de prueba:** usuario `admin`, PIN `2468` (en una base recién sembrada con `php artisan migrate --seed`).

## Usuarios del panel

`/usuarios` administra las cuentas que pueden iniciar sesión — no confundir con `Cliente`, que son los clientes del ISP. Se entra con un **usuario** (una palabra, sin espacios ni acentos) y un **PIN de 4 números**; no se aceptan PIN fáciles como `1111` o `1234`. El **correo es opcional** y solo sirve para recibir el resumen semanal de cobros. No hay roles todavía: cualquier usuario autenticado puede gestionar a los demás. La única regla es que nadie puede eliminar su propia cuenta desde ahí, para no quedarse fuera del panel a mitad de sesión.

Como un PIN de 4 números se adivina probando, después de **5 intentos fallidos** ese usuario queda bloqueado **10 minutos** (además del límite general de 5 intentos por minuto por conexión).

**Cuentas creadas antes del cambio a PIN:** su usuario se tomó de su correo (lo que va antes de la `@`; por ejemplo `admin@satnet.test` → `admin`) y su contraseña anterior sigue funcionando con el enlace "Entra con tu contraseña anterior" del login. Al entrar, cada quien debe ponerse un PIN en Usuarios.

## Recordatorios automáticos

`php artisan satnet:evaluar-suscripciones` envía el recordatorio de pago a las suscripciones que hoy inician su periodo de tolerancia, y queda registrado como tarea programada diaria en `routes/console.php`. Para que corra sola en producción, el servidor necesita el cron de Laravel apuntando a `php artisan schedule:run` cada minuto.

En local, los correos (recordatorios y recibos) no se envían de verdad: `MAIL_MAILER=log` los escribe en `storage/logs/laravel.log`. Configura un proveedor SMTP real en `.env` antes de salir a producción.

## Configuración propia de SATNET

`config/satnet.php` (variables en `.env`):

- **`SATNET_TOLERANCIA_DIAS`** (5): días después del vencimiento antes de marcar a un cliente como "vencido".
- **`SATNET_EVALUACION_HORA`** (08:00): hora a la que corre el recordatorio automático diario a clientes.
- **`SATNET_AVISO_DIAS`** (3): con cuántos días de anticipación se marca una suscripción como "próxima a vencer" en el resumen semanal.
- **`SATNET_RESUMEN_DIA_SEMANA`** (1 = lunes) y **`SATNET_RESUMEN_HORA`** (08:00): cuándo se envía el resumen semanal a los usuarios del panel.

## Recordatorios por WhatsApp

`/avisar` lista a los clientes activos que ya deben al menos un mes, primero los que faltan por avisar hoy. El botón **Recordar por WhatsApp** (también en la lista de cobrar y en la ficha) abre `wa.me` con el mensaje armado por `Suscripcion::mensajeRecordatorio()`: cuándo terminó su periodo, cuántos meses debe y el total. El panel no envía nada por su cuenta: el operador toca *enviar* en WhatsApp. Al tocar el botón se anota el aviso en `avisos_whatsapp` (en segundo plano, con `fetch` + `keepalive`), para mostrar "Avisado hoy" o "Avisado hace 3 días" y no repetirlo.

## Tarjeta de bienvenida

Al crear un cliente, su ficha abre un aviso "¡Cliente registrado!" con el botón **Mandar bienvenida por WhatsApp**. El botón también queda en la ficha (sección *Bienvenida*). `clientes/{cliente}/bienvenida` genera con GD (`App\Support\TarjetaBienvenida`, fuentes DejaVu que ya trae dompdf) un PNG vertical de 1080 px con su paquete, la fecha de instalación (la del enlace o, si no hay, el alta), el día de pago, el primer o próximo pago, los días de tolerancia (`SATNET_TOLERANCIA_DIAS`) con su fecha límite, cómo pagar y el teléfono de contacto. El botón usa el menú de compartir del teléfono, porque `wa.me` no puede llevar imágenes; si el navegador no puede compartir archivos, descarga la imagen.

Los textos del negocio (teléfono, formas de pago, datos de transferencia, dónde pagar, qué pasa si no pagan, mensaje importante) se editan en **Más → Datos de mi negocio** y se guardan en la tabla `ajustes`. Un dato vacío no sale en la tarjeta; uno que nunca se ha guardado usa su valor de fábrica (`Ajuste::valoresDeFabrica()`).

## Resumen semanal de cobros

`php artisan satnet:enviar-resumen-cobros` le manda a cada usuario del panel (no a los clientes) un correo con tres listas: quién vence en los próximos `SATNET_AVISO_DIAS` días, quién está en tolerancia y quién está vencido. Corre solo cada semana (`routes/console.php`), el mismo día y hora configurados arriba. Sirve para no tener que entrar al panel a revisar el dashboard o el calendario de cobros — el aviso llega a la bandeja de entrada.

## Estructura del dominio

`Cliente` → `Suscripcion` (plan + día de pago) → `Pago` → `Recibo`. El estado de cobro (`al_dia` / `tolerancia` / `vencido`) se calcula al vuelo a partir de `fecha_proximo_pago`, nunca se guarda en base de datos.

Cada `Suscripcion` puede tener un `Enlace` (1 a 1): nombre, IP asignada, usuario y contraseña para entrar a la antena (la contraseña con el cast `encrypted`, cifrada con `APP_KEY`: si cambia la clave ya no se pueden leer), MAC, tipo de antena/CPE, nodo o torre de distribución, número de serie, fecha de instalación, estado (activo / suspendido / falla) y coordenadas. Es información técnica del punto de servicio, independiente del estado de cobro — un cliente puede estar al día y tener el enlace caído, o viceversa. Se edita desde la ficha del cliente.

Dar de baja a un cliente (`clientes.toggle-activo`) no lo borra: pone `clientes.activo` en falso, lo que automáticamente lo saca del dashboard, del filtro de cobro y de los recordatorios (`Suscripcion::scopeActivas`), sin perder su historial.

### Cobro por meses completos

Siempre se cobran meses completos: el monto es *meses × precio del plan* y no se puede escribir otra cantidad al cobrar (sí al corregir un pago ya hecho). `Suscripcion::mesesAdeudados()` cuenta los meses vencidos desde `fecha_proximo_pago` hasta hoy, y el botón verde de la lista `/cobrar` y de la ficha cobra todos en un toque, previa confirmación. Si paga menos, se cubren primero los más viejos; si está al día, el mismo botón adelanta meses. Cada `Pago` guarda en `meses` las fechas de corte que cubre y en `estado_anterior` cómo estaba la suscripción, para que **Anular** o **Deshacer** la regresen exacta.

Los meses en que el cliente estuvo dado de baja **no se cobran**: al darlo de baja se guarda `suscripciones.suspendida_desde` y desde ese día ya no se acumulan meses. Al reactivarlo, si no debía nada, el pago mensual vuelve a contar desde ese día (cambia su día de pago). Si debía meses de antes de la baja, se le siguen cobrando y la suspensión queda en `suscripciones.huecos` para que, al terminar de pagarlos, el siguiente mes brinque al día en que volvió.

## Pruebas

```bash
php artisan test
```

45 tests cubren la lógica de cobro (cálculo de tolerancia, ciclo de pago, casos límite de fin de mes), el flujo de pagos (registrar, editar, anular), recordatorios automáticos, búsqueda y baja de clientes, el enlace técnico (incluida la validación de IP duplicada), usuarios del panel, el calendario de cobros, el resumen semanal por correo y el reporte/exportación CSV. También incluyen guardas de regresión para los dos bugs reales que se encontraron durante el desarrollo (el binding de ruta de `planes` y el envío de correo que se quedaba encolado sin worker).

## Reportes

`/reportes/pagos` muestra el total cobrado en un rango de fechas (por defecto, el mes en curso) con exportación a CSV. El dashboard incluye el historial de ingresos de los últimos 6 meses.

## Calendario de cobros

`/calendario` agrupa a los clientes activos por su `dia_pago` (1–31) en tres rangos — inicio, mitad y fin de mes — para ver de un vistazo dónde se concentran los vencimientos y planear cuándo va a haber más actividad de cobranza. El día de pago es propio de cada suscripción, así que clientes con tolerancia a inicio, mitad y fin de mes conviven sin conflicto; esta vista solo los hace visibles agrupados.
