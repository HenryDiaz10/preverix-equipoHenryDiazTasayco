# Bitácora del Día 5 · Agentes y orquestación PREVERIX

Responsable: **Henry Díaz Tasayco**, equipo individual. Fecha: **2026-12-08**, America/Lima.
Construido en el mismo repositorio de los Días 2, 3 y 4, sin borrar ni reiniciar evidencia previa. No se recibieron observaciones docentes adicionales del Día 4 en esta sesión.

## 1. Ruta elegida y justificación

- **Ruta elegida oficialmente: Ruta A (Agente dentro de la aplicación PHP)**, recomendada en la sección 4.2 del Documento 5 para equipos con la integración de Gemini estable desde el Día 4.
- **Justificación:** permite operar todo el flujo (consulta A3/A4 con trazas visibles de llamadas a herramientas, generación del Plan R01 en JSON, validación en código PHP, aprobación humana con botón «Aceptar plan» y exportación inmediata a PDF) dentro de una única interfaz coherente y reproducible, usando exclusivamente la cuenta MySQL de solo lectura `preverix_mcp` (`SELECT`).
- **Compatibilidad adicional con MCP y Ruta B:** para cumplir además con la estructura sugerida en la sección 2 (`mcp/servidor.py` con `ver_vacios`), también se agregaron `ver_vacios` y `ver_expediente` al servidor Python `mcp/servidor.py` (probadas por stdio con `tests/mcp-dia5.py`) y se incluyó un panel colapsable de importación y validación manual de JSON en `?page=agente`.

## 2. Versiones del prompt del agente estratega y autocrítica

| Versión | Archivo | Cambios y validación |
|---|---|---|
| `1.0.0` | `prompts/estratega_v1.md` | Versión inicial redactada con IA incluyendo encabezados normativos (`Propósito`, `Versión`, `Herramientas`, `Salida`, `Reglas`, `Cambios`), las 4 herramientas de solo lectura, el esquema JSON de `plan_r01` y las 7 reglas obligatorias del Documento 5. |
| Crítica | `docs/critica-estratega-v1.md` | Autocrítica técnica solicitada a la IA (sección 6 del Documento 5) detectando 6 oportunidades de endurecimiento: secuencia explícita iniciando por `ver_expediente` para A3, separación estricta entre `cargo_o_canal` y códigos reales de `afirmacion` en `afirmaciones_citadas`, listado literal de las 7 etiquetas válidas de `confianza`, cláusula explícita de defensa INV-7 contra instrucciones en citas, mención explícita de los 6 hitos R01 y reglas exactas de `simulado` y `es_verificacion`. |
| `2.0.0` | `prompts/estratega_v2.md` | Incorpora los 6 ajustes de la crítica preservando `estratega_v1.md` intacto. Verificado en vivo con Gemini (`gemini-3.5-flash-lite`): superó A3, A4a, A4b y A5 (Plan #1 de 6 pasos válido al primer intento). |

## 3. Ubicación exacta en código (auditor, herramientas y validación del plan)

| Componente / Regla | Archivo | Clase / Función o Método | Qué garantiza |
|---|---|---|---|
| **Auditor determinista (5 estados)** | `app/dia5/Auditor.php` | `Auditor::clasificarCelda()`, `Auditor::auditar()` | Clasifica en código puro (0 llamadas a IA) las 9 celdas en `No aplica`, `Sin evidencia`, `Solo sugerida`, `Evidencia parcial` y `Con evidencia del cliente`; genera motivo y tarea correctiva incluyendo consultas ES/EN del D0. |
| **Frase de cierre textual obligatoria** | `app/dia5/Auditor.php` | `Auditor::FRASE_CIERRE_SIN_VACIOS`, `Auditor::auditar()` | `cobertura_total` siempre `false`; con 0 vacíos emite literalmente `Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos`. |
| **Mapa familia × nivel (3 × 3)** | `app/dia5/mapa.php` | Vista `?page=mapa` | Renderiza matriz 3 × 3 coloreada por estado, conteos de cargos/afirmaciones, etiqueta `Simulado`, enlace a P3/P4 y modo simulación A2 en memoria sin alterar la BD. |
| **4 herramientas de solo lectura (PHP)** | `app/dia5/Tools.php` | `Tools::readonlyDb()`, `Tools::execute()`, `buscarCargos()`, `verAfirmaciones()`, `verVacios()`, `verExpediente()` | Conexión dedicada `preverix_mcp` (`SELECT` únicamente; `root` prohibido). No existe ninguna herramienta de escritura. |
| **4 herramientas de solo lectura (MCP)** | `mcp/servidor.py` | `buscar_cargos()`, `ver_afirmaciones()`, `ver_vacios()`, `ver_expediente()` | Servidor FastMCP stdio sobre `preverix_mcp` (`SELECT`); `INSERT` rechazado por MySQL con error `1142`. |
| **Agente Estratega R01** | `app/dia5/Strategist.php` | `Strategist::ask()`, `Strategist::proposePlan()`, `Strategist::runLoop()` | Function Calling acotado (máx. 6 rondas) contra Gemini, trazas persistidas en `agente_consulta`, rechazo de escritura (`detectWriteIntent`). |
| **Validación del Plan R01 en código** | `app/dia5/PlanValidator.php` | `PlanValidator::validate()`, `PlanValidator::saveProposal()`, `PlanValidator::acceptPlan()` | Exige JSON cerrado, 5–8 pasos, cobertura de 6 hitos R01, citas existentes en `afirmacion`, `pertinencia` (`alta|media|baja`) separada de `confianza` (estado de evidencia real en BD), `es_verificacion=true` para sugeridas/pendientes, `simulado=true` para DEMO y sin canales prohibidos. Solo `acceptPlan()` tras POST humano con CSRF inserta acciones en `accion` como `pendiente`. |
| **Reporte R01 imprimible (PDF)** | `app/dia5/reporte.php` | Vista `?page=reporte` | Ficha, mapa 3 × 3, vacíos, plan aceptado con citas, advertencia e informe n8n en una vista imprimible (`@media print`). Ejemplo exportado en `docs/reporte-r01.pdf`. |
| **Endpoints de orquestación n8n** | `app/public/api/auditoria.php` y `app/public/api/informe.php` | Endpoints HTTP GET y POST/GET | `auditoria.php` devuelve el JSON del auditor usando `Tools::readonlyDb()`. `informe.php` valida `resumen <= 1000` caracteres, bloquea correos/teléfonos y guarda solo como dato en `informe_auditoria`, sin envíos externos. |

## 4. Enmiendas a `design.md`

Documentadas en [`docs/enmiendas-dia5.md`](enmiendas-dia5.md) y referenciadas en el apartado **D-18** de `.kiro/specs/preverix-pmv/design.md`. La migración aditiva está en `scripts/migrar-dia5.php` + `database/dia5.sql`.

## 5. Decisiones sobre n8n

- **Instalación elegida:** **n8n local (`v2.49.7`)** en `http://127.0.0.1:5678`, aprovechando el entorno local de la semana 12 y conectando directamente a `http://127.0.0.1:8083/api/auditoria.php` y `http://127.0.0.1:8083/api/informe.php` sin depender de túneles `ngrok` ni exponer la base local a internet.
- **Lanzador seguro:** `scripts/iniciar-n8n.ps1` carga `GEMINI_API_KEY` desde `.env` únicamente en la memoria del proceso (`N8N_BLOCK_ENV_ACCESS_IN_NODE=false`) y nunca imprime la clave.
- **Flujo exportado (`n8n/flujo_auditoria.json`):** exactamente **5 nodos** (`1. Disparador manual` → `2. HTTP Request - Auditar vacios` → `3. IF - Hay vacios` → `4. Gemini - Resumen 5 lineas` → `5. HTTP Request - Guardar informe`), con rama falsa del `IF` enviando directamente `sin_vacios_detectados` al nodo 5 para terminar sin llamar a Gemini. **Sin credenciales ni secretos** en el JSON exportado (usa `{{ $env.GEMINI_API_KEY }}`). Fuera de alcance respetado: 0 correos y 0 mensajes de WhatsApp.
- **Ejecución real comprobada:** workflow importado (`sbfBHGFhgnrQK39D`) y ejecutado con resultado `success`, guardando el **Informe #1** (5 líneas, 504 caracteres) el `2026-12-08 22:41:48`.

## 6. Prompts utilizados con el agente de código y contingencias resueltas

1. Revisión completa del repositorio y del Documento 5: «Revisa cómo se ha estado desarrollando el proyecto, cada carpeta, el código, qué hace y demás. Luego lee el documento de la carpeta DIA 5, qué se tiene que hacer y cómo hacer para sacar 20 según rúbrica».
2. Confirmación de criterios: seguir estrictamente la rúbrica (Ruta A con 4 herramientas de solo lectura + actualización MCP), levantar n8n localmente y partir del estado limpio del Día 4 sin observaciones pendientes.
3. Autocrítica del prompt `estratega_v1.md` registrada en `docs/critica-estratega-v1.md`, que dio origen a `prompts/estratega_v2.md`.
4. **Contingencias resueltas durante la implementación:**
   - Al crecer la barra lateral a 8 opciones, el búfer de salida por defecto de PHP enviaba encabezados antes de detectar un detalle inexistente (`?page=detalle&tipo=cargo&id=99999`), impidiendo devolver HTTP 404. Se resolvió añadiendo `ob_start()` al inicio de `app/public/index.php` y se verificó `STATUS=404`.
   - En la primera exportación de `docs/reporte-r01.pdf`, las insignias de estado en columnas estrechas partían palabras y una fila del plan se dividía entre páginas. Se ajustó `@media print` con `white-space: nowrap` en insignias y `tr { break-inside: avoid; }`, logrando un PDF limpio de 4 páginas.
   - Al iniciar `npx n8n`, npm sufrió un `ECONNRESET` transitorio; se localizó la caché local funcional de n8n `2.49.7` y se actualizó `scripts/iniciar-n8n.ps1` para reutilizarla de inmediato.
