# Seguimiento de cotizaciones

App web para hacer seguimiento de cotizaciones: se sube el PDF de Tango (o cualquier otro PDF, una foto o nada), se completa quién cotizó, el canal y las observaciones, y la app avisa a quién hay que volver a escribir.

## Qué hace

- Carga de a una cotización. Si es un PDF de Tango completa solo número, fecha, cliente, moneda, validez, forma de pago, neto, IVA, total y cantidad de ítems, y abre el formulario para terminar de cargarla.
- Acepta otros PDF o fotos (los datos se completan a mano) y carga sin archivo.
- No duplica cotizaciones de Tango: si el número ya existe, abre la existente.
- Estado (Pendiente / Aprobada / Rechazada), quién cotizó, canal, contacto, persona y observaciones.
- "Para seguir hoy": pendientes sin respuesta después de N días (por defecto 2).
- WhatsApp o email con el mensaje de seguimiento ya escrito. "Marcar como contactado" la deja pendiente N días más y muestra cuántas veces se contactó.
- Motivo de rechazo y marca de "precio vencido" según la validez.
- Historial de cambios por cotización.
- Informes por período y persona: aprobadas, rechazadas, pendientes, montos, tasa de cierre, por mes, top clientes, motivos de rechazo. Copiar resumen y exportar CSV.

## Dos modos

| Modo | Cuándo | Dónde quedan los datos |
|---|---|---|
| **Servidor** | La página se sirve junto a `api.php` con un `config.php` válido (Hostinger) | MySQL, compartidos por todo el equipo. Pide clave. |
| **Local / demo** | Se abre `index.html` directo o con `iniciar.bat` | En el navegador de esa PC (IndexedDB). Trae datos de ejemplo. |

La app detecta sola en qué modo está.

## Archivos

| Archivo | Para qué |
|---|---|
| `index.html` | La app completa (HTML, CSS y JS en un archivo). Lee los PDF con pdf.js desde cdnjs. |
| `api.php` | Backend: login, guardar, borrar, renombrar, subir y ver archivos, configuración y cambio de clave. Crea las tablas solo. |
| `config.example.php` | Modelo de `config.php`: un bloque por subdominio/empresa. |
| `.htaccess` | Fuerza HTTPS y bloquea el acceso web a `config.php` y otros archivos internos. |
| `schema.sql` | Las tablas, por si querés crearlas a mano desde phpMyAdmin. |
| `iniciar.bat` | Para probar en Windows en `http://localhost:3000` (modo local). |

`config.php` **no se sube a GitHub** (está en `.gitignore`): tiene las claves de la base.

## Instalar en Hostinger (primera vez)

1. **Carpeta de la app.** En hPanel > Administrador de archivos, creá `public_html/cotizaciones` y subí: `index.html`, `api.php`, `.htaccess`, `config.example.php`.
2. **Subdominio.** hPanel > Dominios > Subdominios: creá el del cliente (ej. `cliente1.np-websolutions.com`) y en *Carpeta personalizada* elegí `public_html/cotizaciones`. Activá SSL para el subdominio si no se activa solo.
3. **Base de datos.** hPanel > Bases de datos > MySQL: creá una base y un usuario para ese cliente (ej. `u123_cliente1`). Anotá nombre, usuario y contraseña.
4. **config.php.** En la carpeta de la app, copiá `config.example.php` como `config.php` y completá el bloque del subdominio: datos de la base, nombre de la empresa, `clave_inicial` (8+ caracteres) y la carpeta de archivos (fuera de `public_html`).
5. **Probar.** Entrá a `https://cliente1.np-websolutions.com`, ingresá con la clave inicial y cambiala desde Configuración. Las tablas se crean solas en el primer ingreso.

## Sumar un cliente nuevo

1. Crear el subdominio apuntando a la **misma** carpeta `public_html/cotizaciones`.
2. Crear su base MySQL.
3. Agregar su bloque en `config.php`.

## Actualizar la app

Subir el `index.html` / `api.php` nuevos a `public_html/cotizaciones`. Les llega a todos los clientes. No tocar `config.php`.

## Backups

- La base: hPanel > Bases de datos > phpMyAdmin > Exportar (o los backups de Hostinger).
- Los PDF: la carpeta `datos-cotizaciones` (fuera de `public_html`).

## Seguridad

- Una clave por empresa, guardada con `password_hash`. Bloqueo de 15 minutos tras 10 intentos fallidos por IP.
- Sesión con cookie `HttpOnly`, `Secure` y `SameSite=Strict`.
- Archivos subidos: solo PDF, JPG, PNG o WEBP, hasta 15 MB, guardados fuera de la web y servidos solo con sesión iniciada.
- Cada empresa tiene su propia base y su propia carpeta de archivos: los datos nunca se mezclan.

## Pendiente / ideas

- Aviso diario por mail con la lista "para seguir hoy" (cron de Hostinger).
- Cierre automático tras 3 seguimientos sin respuesta.
- Pasar cotizaciones aprobadas al sistema de pedidos.
- Extracción con IA para PDF de otros sistemas.
