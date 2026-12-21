# Seguimiento de cotizaciones

App web para hacer seguimiento de las cotizaciones que se generan en Tango.

## Qué hace

- Se sube una cotización a la vez. Si es un PDF de Tango, completa solo número, fecha, cliente, moneda, validez, forma de pago, neto, IVA, total y cantidad de ítems, y abre el formulario para terminar de cargarla.
- También acepta otros PDF o fotos (se completan los datos a mano) y carga sin archivo.
- No duplica cotizaciones de Tango: si el número ya existe, abre la existente.
- Estado (Pendiente / Aprobada / Rechazada) y quién cotizó (Nico / Nati / Carla) con botones.
- Canal, contacto, persona de contacto y observaciones.
- Lista "Para seguir hoy" con las pendientes sin respuesta después de N días (por defecto 2).
- Botón de WhatsApp o email con mensaje de seguimiento ya escrito; "Marcar como contactado" la deja pendiente N días más y muestra cuántas veces se contactó.
- Motivo de rechazo y marca de "precio vencido" según la validez.
- Informes por período y persona: aprobadas, rechazadas, pendientes, montos, tasa de cierre, por mes, top clientes, motivos de rechazo. Copiar resumen y exportar CSV.
- Historial de cambios por cotización.
- Indicadores: pendiente de respuesta, aprobado, tasa de cierre.

## Cómo usarlo en la PC

Doble clic en `iniciar.bat` (abre http://localhost:3000 con Node o Python), o abrir `index.html` directo en el navegador.

## Estado actual (prototipo)

- Un solo archivo `index.html`, sin build. Usa pdf.js 3.11.174 desde cdnjs para leer los PDF en el navegador.
- Los datos se guardan en IndexedDB del navegador: **no se comparten entre personas ni dispositivos**.
- Sin clave de acceso todavía.

## Próximos pasos

1. Base de datos compartida en Supabase (tablas `cotizaciones` e `historial`, PDFs en Storage).
2. Clave de acceso única para la empresa, validada en el servidor.
3. Deploy en Vercel.
4. Opción de extracción con IA para PDFs con otros formatos (otras empresas).
