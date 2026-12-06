# ADR-001. Fuente obligatoria en aplicación y base de datos

Estado: decisión de diseño para implementación. Responsable: Henry Díaz Tasayco.

## Contexto

PREVERIX orienta decisiones comerciales para FRP/PRFV en Las Bambas. Una afirmación sin respaldo puede convertir una sugerencia en un supuesto hecho. El D0 E1 y el invariante INV-1 exigen rechazar toda afirmación sin fuente, incluso si el alta proviene de un proceso distinto del formulario. El extractor propone candidatos; no es autoridad para persistir ni para validar que una fuente sea oficial. Además, la regla de datos exige fuentes oficiales públicas para los atributos reales de la organización.

## Decisión

Aplicar la restricción en ambas capas. `AfirmacionService` valida fuente existente, pasaje, localizador, estado, política de datos y aprobación humana; MySQL exige `afirmacion.fuente_id NOT NULL` y clave foránea con `ON DELETE RESTRICT`. La fuente primaria es obligatoria incluso cuando se añaden respaldos por `afirmacion_fuente`. Las inferencias guardan fuentes de contexto y se muestran como inferencias. Un candidato sin respaldo permanece rechazado o pendiente de revisión fuera de las afirmaciones.

Referencia ejecutable futura: [R-01](../../.kiro/specs/preverix-pmv/requirements.md#r-01), [D-01](../../.kiro/specs/preverix-pmv/design.md#d-01) y tareas T-05/T-13. Una fuente existente no basta: PHP verifica oficialidad y que la cita respalde el atributo; la FK solo prueba existencia referencial.

## Alternativas descartadas

| Alternativa | Motivo para descartarla |
|---|---|
| Solo aplicación | Un script o ruta nueva podría insertar sin fuente; el invariante depende de recordar la validación en cada entrada. |
| Solo base de datos | La FK no comprueba pertinencia del pasaje, oficialidad, datos personales ni explica el rechazo al usuario. |
| Guardar primero y completar fuente después | Permite estados persistidos sin respaldo y contradice INV-1; los candidatos tienen su propia revisión. |

## Consecuencias

Las altas deben registrar primero la fuente y aprobar la afirmación en una transacción. Las fuentes usadas no pueden borrarse; se deshabilitan para nuevas cargas preservando el historial. Se duplica parte del control estructural, pero cada capa cubre una falla distinta. Las pruebas deben intentar el rechazo tanto por API como por acceso SQL autorizado de prueba, comprobar cero altas y confirmar un motivo de error saneado. No se presenta la validación sintáctica como verificación de verdad.
