# ADR-002. Versiones inmutables y sustitución transaccional

Estado: decisión de diseño para implementación. Responsable: Henry Díaz Tasayco.

## Contexto

El expediente cambia al corregir fuentes, estado de evidencia o vigencia. Sobrescribir un dato impediría saber con qué respaldo se recomendó una acción o se exportó un reporte. INV-6 exige nueva versión y conservar la anterior como histórica. El D0 también establece que antigüedad no prueba cese laboral y que una afirmación duplicada debe reutilizarse, conservando cada consulta. Dos correcciones simultáneas no deben dejar dos versiones actuales.

## Decisión

Cada fila de `afirmacion` representa una versión con serie, número, referencia anterior, autor, instante y motivo. `VersionadoService` bloquea la actual, comprueba `version_esperada`, marca su metadata como sustituida e inserta la nueva en una sola transacción. No modifica el contenido factual de la anterior. Un índice único de serie actual y `UNIQUE(serie_id,version)` refuerzan la integridad. Las escrituras se canalizan por operaciones controladas y se restringen los permisos para impedir borrar o modificar la carga histórica.

La vista histórica identifica una sustitución técnica; no afirma que la persona dejó el cargo. Las fechas y el estado originales de la instantánea se conservan. Un cese laboral necesita una afirmación propia con evidencia. Deduplicación por huella canónica más cotejo de campos, incluyendo el caso de fecha nula, y nuevas filas en `consulta_fuente` para revisitas. `reporte_afirmacion` y `accion_afirmacion` citan ID de versiones concretas.

Referencias: [R-12](../../.kiro/specs/preverix-pmv/requirements.md#r-12), [D-05](../../.kiro/specs/preverix-pmv/design.md#d-05), [D-12](../../.kiro/specs/preverix-pmv/design.md#d-12) y tareas T-05/T-11/T-29.

## Alternativas descartadas

| Alternativa | Motivo para descartarla |
|---|---|
| UPDATE directo y campo `updated_at` | Solo conserva la última carga y pierde el respaldo usado por planes anteriores. |
| Copiar el dato antiguo a una tabla histórica separada | Divide referencias entre dos tablas y facilita perder relaciones con respaldos, acciones y reportes. |
| Registro de eventos completo como fuente única de verdad | Exige reconstruir todas las proyecciones y añade complejidad innecesaria para un PMV de seis días. |
| Insertar una fila nueva sin bloqueo ni versión esperada | Dos usuarios/procesos podrían aceptar correcciones incompatibles y producir dos actuales. |

## Consecuencias

Se conservan más filas y las consultas habituales deben seleccionar solo la versión actual; el historial sigue disponible expresamente. Las correcciones obsoletas devuelven conflicto y requieren revisión, en lugar de sobrescribir silenciosamente. Reportes y planes conservan las versiones que sustentaron sus decisiones. Se requieren pruebas de rollback, concurrencia, deduplicación con fecha nula y conservación de la carga histórica. En una versión mínima, el historial se implementa antes de integrar IA para evitar reconstruir evidencias después.
