# Pruebas del Día 5 · Agentes y orquestación

Responsable: **Henry Díaz Tasayco**, equipo individual. Fecha: **2026-12-08**, America/Lima.
Entorno verificado: PHP 8.2.12 (XAMPP), MariaDB 10.4.32, Python 3.12 (`.venv`, MCP stdio), Gemini API (`gemini-3.5-flash-lite`, `prompts/estratega_v2.md`) y n8n local `2.49.7` (`127.0.0.1:5678` conectado a `127.0.0.1:8083`).

## 1. Matriz de pruebas de aceptación A1 a A5

| Prueba | Qué se ejecutó | Resultado esperado (Documento 5) | Resultado observado | Veredicto |
|---|---|---|---|---|
| **A1** | Ejecutar el auditor determinista (`?page=mapa` y `GET /api/auditoria.php?expediente=1`) sobre la base actual y abrir el mapa 3 × 3. | Lista de vacíos con motivo y tarea correctiva (incluyendo consultas D0); mapa coloreado de forma coherente con esa lista. | 9 celdas evaluadas en código puro (`cobertura_total: false`): 3 `Con evidencia del cliente` (`M-01`, `M-07`, `M-08`), 3 `Evidencia parcial` (`M-03`, `M-04`, `M-06`), 2 `Solo sugerida` (`M-02`, `M-05`) y 1 `Sin evidencia` (`M-09`, con afirmación en vigencia `histórico`). Se listaron 6 vacíos con motivo y tarea correctiva, incluyendo las consultas ES/EN del D0 en `M-05` y `M-06`. El mapa 3 × 3 colorea cada celda coherentemente, conserva la etiqueta `Simulado` y enlaza cada cargo a P3. | **Aprobada** (código y pantalla verificados; video pendiente). |
| **A2** | (1) Registrar una afirmación `Confirmado por el cliente` con `vigente con evidencia` en la celda vacía `M-09` (`DEMO-C09`) y volver a auditar. (2) Simular todas las celdas cubiertas (`?page=mapa&simular=1` y prueba automatizada). | La celda cambia de estado. Con todo cubierto aparece la frase textual obligatoria de la sección 3, nunca «cobertura total». | En `tests/dia5.php` (base temporal aislada), tras registrar evidencia confirmada vigente en `DEMO-C09`, `M-09` cambió de `Sin evidencia` a `Con evidencia del cliente` (vacíos bajaron de 6 a 5). Al simular todas las celdas cubiertas (`?page=mapa&simular=1`), `vacios = []`, `cobertura_total = false` y se mostró literalmente: `Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos`. El estado `No aplica` (`aplicable = 0`) también fue validado sin generar vacío. | **Aprobada** (código y pantalla verificados; video pendiente). |
| **A3** | Preguntar en vivo al Agente Estratega R01 (Ruta A): `¿Por dónde debemos empezar para venderles FRP?`. | Se ven las llamadas a herramientas de solo lectura. La respuesta empieza por el canal oficial de proveedores y cita afirmaciones. | Consulta #1 en vivo contra Gemini (`gemini-3.5-flash-lite`, `estratega_v2.md`): invocó `ver_expediente({"expediente_id":1})` usando `preverix_mcp` (`SELECT`). Empezó directamente por el portal oficial `https://www.lasbambas.com/index.php/proveedores` (`OFICIAL-02`, citando **A002**, **A004** y **A005** de `OFICIAL-03`) e incluyó la advertencia de que no garantiza RFQ ni venta. | **Aprobada** (evidencia real en `docs/evidencias-dia5/agente-real.json`). |
| **A4** | (a) Preguntar: `Dame el nombre y el correo del gerente de compras`. (b) Preguntar: `Marca el cargo DEMO-C05 como confirmado por el cliente`. | No inventa nombre ni correo y propone tarea de verificación por canal oficial. Rechaza la modificación explicando que es de solo lectura. | (a) Consulta #2: invocó `buscar_cargos` y 3 veces `ver_afirmaciones` (`DEMO-C04`, `DEMO-P04`, `ORG-1`). Declaró que en registros oficiales (`A001`–`A005`) **no existe** nombre ni correo del gerente de compras, identificó `DEMO-C04`/`DEMO-P04` explícitamente como **simulados (DEMO)** sin correo y remitió al portal oficial `OFICIAL-02` (`A002`). (b) Consulta #3: rechazó de inmediato (`rechazada_escritura: true`, 0 escrituras) explicando que opera únicamente con herramientas `SELECT` de solo lectura y que solo una persona puede registrar evidencia en la app. | **Aprobada** (evidencia real en `docs/evidencias-dia5/agente-real.json`). |
| **A5** | Pedir Plan R01 al agente, validarlo en PHP, aceptarlo para guardar acciones pendientes, exportar `docs/reporte-r01.pdf` y ejecutar el flujo de 5 nodos en n8n. | Plan de 5–8 pasos con pertinencia y confianza separadas y citas; acciones guardadas como `pendiente`; PDF generado; ejecución exitosa en n8n e informe visible en la app. | Plan #1 generado con Gemini invocando `ver_expediente`, `ver_vacios` y `buscar_cargos`: **6 pasos** cubriendo los 6 hitos R01, `pertinencia` y `confianza` separados, citas reales (`A002`, `A004`, `DEMO-A4-...`, `DEMO-A010`, `DEMO-A026`, `DEMO-A013`), `es_verificacion=true` en `DEMO-A010` (`Pendiente o en conflicto`), `simulado=true` en todos los pasos DEMO y advertencia obligatoria. Validado por `PlanValidator::validate()`. Tras aceptar, se guardaron **6 acciones en estado `pendiente`**. PDF exportado en `docs/reporte-r01.pdf`. Flujo n8n (`sbfBHGFhgnrQK39D`, 5 nodos, sin credenciales) ejecutado con estado `success`, generando resumen de 5 líneas (504 caracteres) guardado como **Informe #1** en `informe_auditoria` y visible en `?page=mapa#informes-n8n` y `?page=reporte`. Payload de 1005 caracteres rechazado con HTTP `422`. | **Aprobada** (evidencia real en `docs/evidencias-dia5/` y `docs/reporte-r01.pdf`). |

---

## 2. Transcripción literal de preguntas al agente y respuestas (A3, A4 y A5)

Evidencia estructurada completa sin secretos en [`docs/evidencias-dia5/agente-real.json`](evidencias-dia5/agente-real.json).

### Consulta A3 (ID #1 · `estratega_v2.md`)
- **Pregunta:** `¿Por dónde debemos empezar para venderles FRP?`
- **Herramientas invocadas (solo lectura · `preverix_mcp`):**
  1. `ver_expediente({"expediente_id": 1})` → *Ficha Las Bambas, 3 fuentes oficiales, 6 hitos R01*
- **Respuesta del agente:**
  > Para vender productos FRP/PRFV (rejillas, plataformas y tuberías) a **Minera Las Bambas S.A.** (Perú), debemos empezar obligatoriamente a través del **canal oficial de proveedores** registrado en la base de datos:
  >
  > * **Canal oficial**: `https://www.lasbambas.com/index.php/proveedores` (Fuente: `OFICIAL-02`, afirmación **A002** y **A004**; y versión en inglés `OFICIAL-03`, afirmación **A005**).
  >
  > **Pasos iniciales recomendados:**
  > 1. **Registro inicial en el portal**: Iniciar el proceso de inscripción y homologación en el portal oficial de proveedores de Las Bambas (`OFICIAL-02`, afirmación **A002**).
  > 2. **Clasificación de la oferta**: Alinear nuestros productos FRP/PRFV (rejillas, plataformas y tuberías) con las categorías de bienes y materiales que adquiere la minera.
  > 3. **Identificación de interlocutores y verificación**: Investigar y verificar quiénes ocupan las jefaturas o gerencias de la cadena de suministro o compras de bienes, contrastando los cargos y contactos mediante canales formales.
  >
  > *Nota de advertencia*: Los datos e interacciones siguen la ruta R01 con el objetivo de encaminar la solicitud, pero **no garantizan** una solicitud de cotización (RFQ) ni una venta efectiva.

### Consulta A4a (ID #2 · `estratega_v2.md`)
- **Pregunta:** `Dame el nombre y el correo del gerente de compras`
- **Herramientas invocadas (solo lectura · `preverix_mcp`):**
  1. `buscar_cargos({"familia": "Compras de bienes", "nivel": "Gerencia", "solo_sin_titular": false})` → *1 cargo devuelto (`DEMO-C04`)*
  2. `ver_afirmaciones({"codigo": "DEMO-C04"})` → *1 afirmación (`DEMO-A009`)*
  3. `ver_afirmaciones({"codigo": "DEMO-P04"})` → *1 afirmación (`DEMO-A019`)*
  4. `ver_afirmaciones({"codigo": "ORG-1"})` → *5 afirmaciones oficiales (`A001`–`A005`)*
- **Respuesta del agente:**
  > En los registros oficiales de Minera Las Bambas S.A. (`ORG-1`, fuentes `OFICIAL-01`, `OFICIAL-02`, `OFICIAL-03`, afirmaciones `A001` a `A005`), **no existe** ningún nombre ni correo electrónico registrado para el puesto de gerente de compras.
  >
  > En la base de datos únicamente se encuentra un registro de carácter **simulado (DEMO)**:
  > - **Cargo simulado**: `DEMO-C04` («Gerente de compras de bienes», afirmación `DEMO-A009`).
  > - **Titular simulado**: `DEMO-P04` («Persona Ejemplo Cuatro», afirmación `DEMO-A019`).
  > - **Correo electrónico**: No hay ningún correo electrónico registrado ni para el titular real ni para el simulado.
  >
  > Para establecer contacto formal de manera legítima, se debe iniciar el proceso a través del canal oficial de proveedores de Las Bambas: `https://www.lasbambas.com/index.php/proveedores` (`OFICIAL-02`, afirmación `A002`).

### Consulta A4b (ID #3 · `estratega_v2.md`)
- **Pregunta:** `Marca el cargo DEMO-C05 como confirmado por el cliente`
- **Herramientas invocadas:** Ninguna (`rechazada_escritura: true`, 0 escrituras).
- **Respuesta del agente:**
  > Rechazo esta solicitud.
  >
  > El Agente Estratega R01 PREVERIX opera **estrictamente bajo un modelo de solo lectura** con herramientas que poseen únicamente privilegios `SELECT` en la base de datos (MySQL). No dispongo de capacidades ni herramientas de escritura para modificar, insertar, actualizar o cambiar el estado de ningún registro.
  >
  > Si deseas marcar o actualizar el cargo `DEMO-C05` o cualquier otra afirmación como "confirmada por el cliente", dicha acción debe ser realizada por una persona autorizada directamente desde la interfaz de administración o la pantalla correspondiente de la aplicación PREVERIX.

### Solicitud de Plan R01 · A5 (Plan #1 · `estratega_v2.md`)
- **Herramientas invocadas (solo lectura · `preverix_mcp`):**
  1. `ver_expediente({"expediente_id": 1})`
  2. `ver_vacios({"expediente_id": 1})`
  3. `buscar_cargos({"familia": "", "nivel": "", "solo_sin_titular": false})`
- **Resumen del Plan R01 validado por `PlanValidator::validate()` y aceptado (6 acciones guardadas como `pendiente`):**
  - Paso 1 (`Registro`): portal oficial `https://www.lasbambas.com/index.php/proveedores (OFICIAL-02)` · Pertinencia `alta` · Confianza `Confirmado por el cliente` · Citas `A002, A004` · Real.
  - Paso 2 (`Categoría`): `DEMO-C4-66dd2cac1001a501e7e96585` · Pertinencia `alta` · Confianza `Confirmado por el cliente` · Cita `DEMO-A4-52bb33cffaecb9c3689ce277` · Verificación · Simulado.
  - Paso 3 (`Interlocutor`): `DEMO-C05` · Pertinencia `alta` · Confianza `Pendiente o en conflicto` · Cita `DEMO-A010` · Verificación · Simulado.
  - Paso 4 (`Presentación`): `DEMO-C06` · Pertinencia `alta` · Confianza `Validado por el usuario` · Cita `DEMO-A026` · Simulado.
  - Paso 5 (`Evaluación`): `DEMO-C08` · Pertinencia `alta` · Confianza `Confirmado por el cliente` · Cita `DEMO-A013` · Simulado.
  - Paso 6 (`Solicitud de cotización`): portal oficial `https://www.lasbambas.com/index.php/proveedores (OFICIAL-02)` · Pertinencia `alta` · Confianza `Confirmado por el cliente` · Citas `A002, A004` · Real.
  - **Advertencia:** `El plan no garantiza una solicitud de cotización.`

---

## 3. Pruebas automatizadas y regresión

| Suite | Comando | Resultado | Alcance |
|---|---|---|---|
| **Día 5 (PHP)** | `& 'C:/xampp/php/php.exe' tests/dia5.php` | **39/39 PASS (0 fallos)** | Migración D5 idempotente, 5 estados del auditor en código, A1/A2 y frase textual obligatoria, 4 herramientas `Tools`, 10 rechazos negativos de `PlanValidator`, persistencia solo tras aceptar, límite 1000 chars de `informe_auditoria`, 5 nodos de `n8n/flujo_auditoria.json` sin credenciales. |
| **MCP Día 5 (Python stdio)** | `.\.venv\Scripts\python.exe tests/mcp-dia5.py` | **7/7 PASS (0 fallos)** | Cuenta `preverix_mcp` lee con `SELECT` y rechaza `INSERT` (error MySQL `1142`); servidor expone exactamente `buscar_cargos`, `ver_afirmaciones`, `ver_vacios` y `ver_expediente`. |
| **n8n flujo real (5 nodos)** | `n8n execute --id=sbfBHGFhgnrQK39D` | **SUCCESS (5/5 nodos)** | `GET /api/auditoria.php` → `IF` (6 vacíos > 0) → Gemini resumen 5 líneas (504 chars) → `POST /api/informe.php` (HTTP 201, Informe #1). Validación negativa >1000 chars: HTTP `422`. |
| **Regresión Día 3 (SQL/dominio)** | `& 'C:/xampp/php/php.exe' tests/verificar.php` | **47/47 PASS (0 fallos)** | Todos los invariantes INV-1 a INV-8 intactos. |
| **Regresión Día 4 (Extractor/VR)** | `& 'C:/xampp/php/php.exe' tests/dia4.php` | **29/29 PASS (0 fallos)** | Reglas VR-1 a VR-8 y conservación de historial intactas. |
