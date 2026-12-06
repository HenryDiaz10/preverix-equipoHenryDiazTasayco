# Verificación automatizada del Día 3

Ejecución real: 2026-12-06 17:56:01 America/Lima. Base temporal limpia; no modifica la demostración.

| Comprobación | Resultado | Evidencia |
|---|---|---|
| Instalación limpia: schema.sql + seed.sql | PASS | MariaDB 10.4.32-MariaDB |
| Nueve entidades exactas | PASS |  |
| Semilla: organizacion | PASS | 1 |
| Semilla: fuente | PASS | 6 |
| Semilla: cargo | PASS | 10 |
| Semilla: persona | PASS | 8 |
| Semilla: vinculo | PASS | 8 |
| Semilla: afirmacion | PASS | 26 |
| Semilla: celda_matriz | PASS | 9 |
| Semilla: expediente | PASS | 1 |
| Semilla: accion | PASS | 6 |
| Siete estados y tres vigencias | PASS |  |
| 25 afirmaciones distintas + una versión adicional | PASS |  |
| Tres fuentes oficiales, tres DEMO | PASS |  |
| Datos oficiales de organización, tres fuentes distintas | PASS |  |
| Todas las personas son DEMO | PASS |  |
| Tres familias y tres niveles | PASS |  |
| V2: dos títulos ingleses y traducciones separadas | PASS |  |
| V3: cargos sin titular | PASS |  |
| V3: dos vínculos sin cargo | PASS |  |
| Seis acciones R01 pendientes | PASS |  |
| Prioridades críticas M-05, M-06, M-08 | PASS |  |
| Sin columnas de correo ni teléfono | PASS |  |
| Persona sin campo cargo | PASS |  |
| V1: INSERT directo sin fuente | PASS | SQLSTATE 23000 · cannot be null |
| INV-1: fuente inexistente | PASS | SQLSTATE 23000 · foreign key |
| INV-5: estado ajeno al catálogo | PASS | SQLSTATE 23000 · CONSTRAINT |
| INV-5: vigencia ajena al catálogo | PASS | SQLSTATE 23000 · CONSTRAINT |
| Estados exactos: rechazar cambio de mayúsculas | PASS | SQLSTATE 23000 · CONSTRAINT |
| INV-4: fecha de consulta obligatoria | PASS | SQLSTATE 23000 · cannot be null |
| INV-8: persona sin prefijo DEMO | PASS | SQLSTATE 23000 · CONSTRAINT |
| Prefijo DEMO exacto: rechazar minúsculas | PASS | SQLSTATE 23000 · CONSTRAINT |
| INV-8: persona real rechazada | PASS | SQLSTATE 23000 · CONSTRAINT |
| No atribuir simulaciones a fuente real | PASS | SQLSTATE 45000 · Dato DEMO |
| INV-6: UPDATE de valor rechazado | PASS | SQLSTATE 45000 · inmutable |
| INV-6: tampoco cambiar solo mayúsculas | PASS | SQLSTATE 45000 · inmutable |
| INV-6: DELETE de evidencia rechazado | PASS | SQLSTATE 45000 · No se elimina |
| Fuente citada inmutable | PASS | SQLSTATE 45000 · inmutable |
| V1: servicio rechaza fuente vacía | PASS |  |
| Contactos rechazados en atributos | PASS |  |
| V4: nueva versión 2 y anterior histórica | PASS |  |
| V4: contenido y respaldo anterior conservados | PASS |  |
| Directorio proyecta el título corregido | PASS |  |
| Edición obsoleta rechazada | PASS |  |
| Rollback de corrección fallida | PASS |  |
| Una sola versión actual por serie | PASS |  |
| V5: confirmado y sugerido presentes | PASS |  |

Total: 47 comprobaciones; 0 fallos.

Estas pruebas no reemplazan las cinco demostraciones en video. La revisión visual se registra en la bitácora.
