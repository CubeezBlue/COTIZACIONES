# Seguimiento de cotizaciones

App web para hacer seguimiento de las cotizaciones que se generan en Tango.

## Qué hace

- Se arrastran los PDF de cotización de Tango y la app completa sola: número, fecha, cliente, moneda, validez, forma de pago, neto, IVA, total y cantidad de ítems. El PDF queda adjunto.
- No duplica cotizaciones: si el número ya existe, la ignora.
- Estado (Pendiente / Aprobada / Rechazada) y quién cotizó (Nico / Nati / Carla) con botones.
- Canal, contacto, persona de contacto y observaciones.
- Lista "Para seguir hoy" con las pendientes sin respuesta después de N días (por defecto 2).
- Botón de WhatsApp o email con mensaje de seguimiento ya escrito; "Ya le escribí" registra el seguimiento y reprograma.
- Historial de cambios por cotización.
- Indicadores: pendiente de respuesta, aprobado, tasa de cierre.

## Estado actual (prototipo)

- Un solo archivo `index.html`, sin build. Usa pdf.js 3.11.174 desde cdnjs para leer los PDF en el navegador.
- Los datos se guardan en IndexedDB del navegador: **no se comparten entre personas ni dispositivos**.
- Sin clave de acceso todavía.

## Próximos pasos

1. Base de datos compartida en Supabase (tablas `cotizaciones` e `historial`, PDFs en Storage).
2. Clave de acceso única para la empresa, validada en el servidor.
3. Deploy en Vercel.
4. Opción de extracción con IA para PDFs con otros formatos (otras empresas).
