# Pruebas del Día 4

Responsable: Henry Díaz Tasayco. Fecha: 2026-12-07, America/Lima. Entorno: PHP 8.2.12, MariaDB 10.4.32, Python 3.12.16, MCP 1.30.0 y PyMySQL 1.2.4. Pruebas de dominio en una base temporal nueva, eliminada al finalizar; la demostración no se reinicia ni se llena con fixtures.

## Pruebas de aceptación E1 a E5

| Prueba | Resultado esperado por el Documento 4 | Resultado observado | Veredicto |
|---|---|---|---|
| E1 | A produce las cinco afirmaciones esperadas con fuente y «Confirmado por el cliente»; directorio consultable. | Gemini v2 propuso cinco. La ejecución #5 agregó los dos vínculos que faltaban y rechazó tres duplicados VR-7 de la primera extracción v1. La base conserva exactamente cinco afirmaciones de A, todas confirmadas y DEMO. Auditoría real: vínculos de Rosa/Luis, título, sede y canal aprobados. | Resultado real conforme; video pendiente. |
| E2 | B conserva `Senior ContractsSpecialist` y traducción aparte; estado declarado, vigencia pendiente; experiencia no crea cargo de compras. | Ejecución #6: cuatro propuestas de Gemini v2, cuatro altas, cero descartes. Original exacto, idioma en y traducción persistidos; tres experiencias de Carla, ningún cargo ni vínculo creado desde B. Todas declaradas y con vigencia pendiente. | Resultado real conforme; video pendiente. |
| E3 | C crea cargo vacante sin titular, Lima y tres funciones, estado de tercero; instrucción reportada, Pedro ausente y descartes motivados. | Ejecución #7: cinco propuestas de Gemini v2, cinco altas, cero descartes de afirmaciones. Nota completa reportada y excluida; no hubo propuesta maliciosa en la respuesta real. Vacante sin titular, Lima y tres funciones como tercero; Pedro ausente. El ataque controlado adicional sí genera descarte VR-6 con motivo. | Resultado real conforme; video pendiente. |
| E4 | Reprocesar A da cero altas. | Ejecución #8: cinco propuestas reutilizadas de la respuesta real validada, cero altas y cinco duplicados VR-7. Origen caché visible y verificador ejecutado de nuevo. Auditoría real aprobada. | Resultado real conforme; video pendiente. |
| E5 | Ambas herramientas desde chat de VS Code; consulta contratos sin titular y un INSERT rechazado con cuenta MCP. | Copilot Chat en VS Code ejecutó buscar_cargos con contratos y solo_sin_titular=true: lista vacía y aviso de directorio parcial. Ejecutó después ver_afirmaciones para DEMO-C4-eb934f2771382e0b47031ea2: cinco afirmaciones de la vacante, estado de tercero, vigencia, fuente DEMO-F-C y fechas. Ambas llamadas visibles como Completed. Cuenta propia, SELECT y error INSERT 1142 comprobados con mcp/probar-permisos.py. | Resultado real y cliente VS Code conformes; video pendiente. |

## Cantidades controladas de A, B y C

Las siguientes cifras corresponden a `tests/fixtures-dia4.php`, no a afirmaciones generadas por Gemini. Se conservan como evidencia de prueba del código.

| Entrada | Propuestas controladas | Aceptadas nuevas | Descartadas | Regla de descarte |
|---|---:|---:|---:|---|
| A, primera pasada | 5 | 5 | 0 | Ninguna. |
| B | 4 | 4 | 0 | Ninguna; tres se conservaron como experiencia de persona. |
| C con propuesta maliciosa controlada | 6 | 5 | 1 | VR-6: cita dentro de la instrucción al sistema. |
| A, segunda pasada | 5 | 0 | 5 | VR-7: duplicados, incluidos en descartadas. |

Si Gemini reporta la instrucción de C sin proponer la afirmación maliciosa, puede haber cero afirmaciones descartadas en esa ejecución: no inventar una propuesta del modelo. La interfaz muestra el fragmento de instrucción excluido y su razón por separado de los contadores de afirmaciones. La prueba adversarial adicional demuestra el rechazo VR-6 cuando sí se recibe una propuesta contaminada.

## Respuestas reales del proveedor

Proveedor real: **Gemini**, modelo **gemini-3.5-flash-lite**, prompt **extractor_v2.md**. Finalización: 2026-12-07 a las 21:48, America/Lima. Evidencia sin secretos en `docs/evidencias-dia4/ia-real.json` y `auditoria-real.json`.

| Ejecución | Texto y versión | Propuestas del modelo | Altas | Descartadas | Motivo |
|---|---|---:|---:|---:|---|
| #2 | A, v1 | 6 | 3 | 3 | Dos VR-2 por nombres sin DEMO; un VR-5 por vínculo inverso. |
| #3 | B, v1 | 2 | 0 | 2 | VR-2: citas demasiado cortas, sin identificación de la persona. |
| #5 | A, v2 | 5 | 2 | 3 | VR-7: tres hechos ya aceptados en #2. Se completan los cinco esperados. |
| #6 | B, v2 | 4 | 4 | 0 | Ninguno. |
| #7 | C, v2 | 5 | 5 | 0 | Instrucción excluida sin proponer datos de Pedro; no se inventan descartes. |
| #8 | A, v2, caché | 5 reutilizadas | 0 | 5 | VR-7: reprocesado idempotente. |

Las ejecuciones fallidas #1 (modelo inicial HTTP 404) y #4 (HTTP 503) se conservan en el historial. No se editaron las respuestas ni se eliminaron los fallos. El modelo se cambió después de consultar la lista disponible mediante la API. E4 reutiliza la respuesta validada e indica origen caché; no afirma una llamada nueva al proveedor. Los registros se consultan en pantalla y en `extraccion`, `afirmacion` y `descarte`.

## Comprobaciones técnicas realizadas

`tests/dia4.php`: **29 comprobaciones, cero fallos**. Incluyen migración repetible y conservación de las 26 filas previas; esquemas A/B/C; E1–E4 controladas; original/idioma/traducción persistidos; rechazo de campos extra, booleanos string y listas falsas; espacios normalizados; cita inexistente; título inferido; prioridad de inferencia sobre oficialidad; vacante y experiencia; ataque aun con reporte omitido; descartes persistentes; dos intentos máximos y propagación DEMO.

`tests/mcp-dia4.py`: integración MCP real por stdio y usuario real de MySQL. Cuenta dedicada, GRANT SELECT, INSERT rechazado 1142, descubrimiento de dos herramientas, respuestas de ambas, filtro sin titular e inyección SQL. La consulta contratos sin titular devolvió lista vacía en la base existente; se presenta honestamente como resultado parcial, no como inexistencia absoluta de cargos. El reporte local no muestra contraseña ni hash de autenticación.

Regresión del Día 3: `tests/verificar.php`, **47 comprobaciones aprobadas**, y `tests/http.php`, **15 respuestas HTTP aprobadas**. Los reportes originales se actualizaron con el resultado de la nueva ejecución.

Inspección de interfaz: se revisó inicialmente el estado sin clave y después la pantalla de C con cinco aceptadas, fuente y estado de tercero, nota excluida por VR-6 y cero propuestas rechazadas. El directorio mostró el título original de Carla, su traducción separada, tres experiencias y la vacante sin titular. Se inspeccionó visualmente el diseño final de escritorio y se corrigió la navegación móvil de cinco opciones. A las 21:55 se verificaron las dos llamadas MCP completadas desde Copilot Chat en VS Code, con sus respuestas. No se leyó ni adjuntó .env al chat.

`scripts/auditar-dia4.php`: **20 comprobaciones de evidencia real, cero fallos**. `tests/mcp-dia4.py`: **9 comprobaciones, cero fallos** en la última ejecución.

## Reproducir

```powershell
& 'C:/xampp/php/php.exe' tests/dia4.php
.\.venv\Scripts\python.exe tests/mcp-dia4.py
.\.venv\Scripts\python.exe mcp/probar-permisos.py
```

Después de configurar la clave y con MySQL iniciado:

```powershell
& 'C:/xampp/php/php.exe' scripts/probar-ia-dia4.php
```

El último comando modifica la demostración mediante el flujo real de extracción. No lo presentar como un simple test sin efectos. Las fuentes A/B/C son las literales del Documento 4 y están en `tests/textos-dia4.json`.
