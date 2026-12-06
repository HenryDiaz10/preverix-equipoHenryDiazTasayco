# Verificación HTTP del Día 3

Ejecución real: 2026-12-06 18:49:49 America/Lima. Aplicación PHP real en 127.0.0.1:8083. Todas las escrituras de esta prueba son intentos rechazados.

| Comprobación | Resultado |
|---|---|
| GET expediente | PASS |
| GET directorio | PASS |
| GET detalle&tipo=cargo&id=1 | PASS |
| GET afirmacion | PASS |
| V3: cargos sin titular y personas sin cargo en HTTP | PASS |
| Filtros combinados familia y nivel | PASS |
| V5: sugerencias con texto y estilo distintos | PASS |
| P3: tres enlaces oficiales y dos fechas | PASS |
| Fuente DEMO enlazada y consultable | PASS |
| V1: POST sin fuente rechazado por PHP (422) | PASS |
| POST DEMO con fuente real rechazado (422) | PASS |
| Protección CSRF rechaza token ajeno | PASS |
| P1: POST sin país rechazado (422) | PASS |
| Detalle inexistente responde 404 | PASS |
| Configuración fuera de la raíz pública (404) | PASS |

15 comprobaciones; 0 fallos.
