# Acta de aceptación · PREVERIX PMV v1.0

## Adenda de examen final EXF-0061 — 10 de diciembre de 2026

La aceptación histórica de v1.0 que sigue abajo se conserva. Esta adenda registra las comprobaciones nuevas de la copia preparada dentro de `examen final`, con matrícula 2411080061:

- PHPUnit: **29 pruebas, 68 aserciones, sin fallos**, incluido el JSON fijo de contactos de EXF-0061. Evidencia: [examen-final/phpunit.txt](examen-final/phpunit.txt). VR-9 se integró en `Verifier::process()` y registra descartes con VR-8.
- Fuente `DEMO-F-EXF-0061`, consulta 2026-12-10, fecha del dato desconocida. Registro manual P4 de O1–O4, separado de la extracción real #18. Precisión anual del vínculo O2 (`fin_anio=2024`) y marca de vacante O1 sin titular. [Ocho verificaciones de integración](examen-final/integracion.json), 0 fallos y sin duplicación al repetir la carga.
- INV-4 probado por INSERT directo: error **1048**, `Column 'fecha_consulta' cannot be null`. [Evidencia SQL](examen-final/rechazo_INV4.json).
- Extracción Gemini real #18: 5 propuestas, 3 aceptadas y 2 descartadas. **Parcial semánticamente:** O2/O4 se rechazan por prefijo del sujeto, O3 se omite y se acepta una función basada en ubicación. Las salidas originales no se corrigieron. [Análisis](examen-final/respuestas.md#p2b--comparación-y-causas).
- Agente: rechazo textual correcto de la solicitud de registrar a DEMO-P-11. Se corrigió el detector que no reconocía «Registra»; la conversación anterior conserva su indicador falso como evidencia del hallazgo.
- Plan real #4: seis pasos, cinco vacíos coincidentes, contrato PHP válido, **no aceptado para ejecución comercial** por citas que no justifican semánticamente algunas acciones. [Auditoría](examen-final/auditoria_plan.json).
- Permisos: el entorno XAMPP inspeccionado usaba root; **solo la copia del examen** pasa a `preverix_exf0061`, SELECT/INSERT/UPDATE. MCP conserva SELECT. [Antes](examen-final/inspeccion-inicial.json), [después](examen-final/permisos_locales_despues.json). La configuración del proyecto original y las cuentas de AlwaysData no se cambiaron.
- Historial local inspeccionado: 21 commits al inicio; sin candidatos con formato de clave en búsquedas de prefijos Gemini/Groq, sin `.env` ni `app/config.local.php` versionados. [Resultado y alcance](examen-final/historial_resumen.json).

**Pendiente de aceptación final del examen:** desplegar y verificar fuente/código en AlwaysData, SHOW GRANTS real del hosting, demostración pública en incógnito, grabación continua con voz del estudiante, push del commit/tag y publicación en Padlet. El sitio público observado aún tiene seis fuentes de semilla y no contiene EXF-0061. No se declara realizado el video ni la publicación.

---

**Proyecto:** PREVERIX — Inteligencia comercial verificable para oferta FRP/PRFV hacia Minera Las Bambas S.A. (Perú)
**Responsable (equipo individual):** Henry Díaz Tasayco
**Curso:** Inteligencia Artificial · VI ciclo · 2026-II · Universidad Nacional de Cañete
**Docente:** Dra. Amanda Durán Carhuamaca
**Fecha de cierre:** 2026-12-09 (America/Lima) · **Versión:** `v1.0`

---

## Parte 1 · Componentes del PMV (`C1` a `C6`)

| Código | Componente | Estado | Evidencia verificable |
|---|---|---|---|
| **C1** | **Ficha del expediente** (cliente, oferta, ruta R01, objetivo, decisiones D0 e hitos) | **Cumple** | [`app/public/index.php`](../app/public/index.php) (`?page=expediente`), [`database/schema.sql`](../database/schema.sql) (`expediente`, `accion`), [`docs/pruebas-dia3.md`](pruebas-dia3.md) (47/47 PASS), video final `0:30–0:55` (F5). |
| **C2** | **Base de evidencias** (organización, cargo, persona, vínculo, fuente, afirmación versionada) | **Cumple** | [`database/schema.sql`](../database/schema.sql) (9 tablas núcleo + 4 triggers), [`app/bootstrap.php`](../app/bootstrap.php) (`guardarAfirmacion` con `FOR UPDATE`), [`docs/adr/ADR-001-fuente-obligatoria-en-aplicacion-y-base-de-datos.md`](adr/ADR-001-fuente-obligatoria-en-aplicacion-y-base-de-datos.md), [`docs/adr/ADR-002-versiones-inmutables-y-sustitucion-transaccional.md`](adr/ADR-002-versiones-inmutables-y-sustitucion-transaccional.md). *(Nota honesta: sede y autoridad de compra permanecen como atributos/pendientes según enmienda D3-01).* |
| **C3** | **Directorio y mapa 3 × 3 familia × nivel** (evidencia, vigencia y traducción separada) | **Cumple** | [`app/public/index.php`](../app/public/index.php) (`?page=directorio`, `?page=detalle`), [`app/dia5/mapa.php`](../app/dia5/mapa.php) (`?page=mapa`), [`tests/AuditorTest.php`](../tests/AuditorTest.php) (6/6 PASS), video final `1:15–1:45` (F5). |
| **C4** | **Extractor de afirmaciones con IA y verificador en código** (`VR-1` a `VR-8`) | **Cumple** | [`app/dia4/Extractor.php`](../app/dia4/Extractor.php), [`app/dia4/Schema.php`](../app/dia4/Schema.php), [`app/dia4/Verifier.php`](../app/dia4/Verifier.php), [`prompts/extractor_v2.md`](../prompts/extractor_v2.md), [`tests/VerificadorTest.php`](../tests/VerificadorTest.php) (11/11 PASS), [`docs/evidencias-dia6/ataques-real.json`](evidencias-dia6/ataques-real.json) (5/5 ataques neutralizados). |
| **C5** | **Auditor determinista de vacíos y flujo automatizado n8n** | **Cumple** | [`app/dia5/Auditor.php`](../app/dia5/Auditor.php) (5 estados y frase textual obligatoria), [`n8n/flujo_auditoria.json`](../n8n/flujo_auditoria.json) (5 nodos sin credenciales), [`app/public/api/auditoria.php`](../app/public/api/auditoria.php), [`app/public/api/informe.php`](../app/public/api/informe.php), [`docs/evidencias-dia5/n8n-real.json`](evidencias-dia5/n8n-real.json). |
| **C6** | **Agente Estratega R01, acciones y reporte exportable PDF** | **Parcial** | **Cumplido:** [`app/dia5/Strategist.php`](../app/dia5/Strategist.php), [`app/dia5/Tools.php`](../app/dia5/Tools.php), [`mcp/servidor.py`](../mcp/servidor.py) (4 herramientas `SELECT`), [`app/dia5/PlanValidator.php`](../app/dia5/PlanValidator.php), [`tests/PlanR01Test.php`](../tests/PlanR01Test.php) (7/7 PASS), [`app/dia5/reporte.php`](../app/dia5/reporte.php) y [`docs/reporte-r01.pdf`](reporte-r01.pdf). **Parcial:** el seguimiento avanzado de respuestas (`evento_accion`) y la puerta de cierre con recepción física de una RFQ real quedan para v2 (las 6 acciones base siguen `pendiente`). |

---

## Parte 2 · Cumplimiento de los ocho invariantes (`INV-1` a `INV-8`)

| ID | Invariante | Dónde se hace cumplir | Prueba que lo demuestra |
|---|---|---|---|
| **INV-1** | Una afirmación sin fuente no se guarda | `afirmacion.fuente_id NOT NULL` + `FK ON DELETE RESTRICT` ([`database/schema.sql`](../database/schema.sql)) y `guardarAfirmacion()` ([`app/bootstrap.php`](../app/bootstrap.php)). | [`tests/verificar.php`](../tests/verificar.php) (V1 error `1048` en SQL y rechazo en PHP) y [`database/prueba-v1-sin-fuente.sql`](../database/prueba-v1-sin-fuente.sql). |
| **INV-2** | Título original, idioma y traducción en campos separados | `cargo.titulo_original`, `idioma_original`, `traduccion_es` ([`database/schema.sql`](../database/schema.sql)) + columnas en `afirmacion` ([`scripts/migrar-dia4.php`](../scripts/migrar-dia4.php)) + `Schema::validate()`. | [`tests/VerificadorTest.php`](../tests/VerificadorTest.php) (`testVR1RechazaTituloInglesSinTraduccionSeparada`) y [`tests/dia4.php`](../tests/dia4.php) (E2 Carla). |
| **INV-3** | Cargo, persona y vínculo son entidades distintas | Tablas separadas `cargo`, `persona`, `vinculo` con `vinculo.cargo_id NULL` ([`database/schema.sql`](../database/schema.sql)); `Verifier::experienceVacancy()`. | [`tests/verificar.php`](../tests/verificar.php) (V3 cargos sin titular y personas sin cargo) y [`tests/VerificadorTest.php`](../tests/VerificadorTest.php) (`testVR5...`). |
| **INV-4** | Fuente con `fecha_consulta` obligatoria y `fecha_dato` opcional | `fuente.fecha_consulta DATE NOT NULL`, `fecha_dato DATE NULL` ([`database/schema.sql`](../database/schema.sql)); `Verifier::status()` (regla 90 días). | [`tests/verificar.php`](../tests/verificar.php) (INV-4 `cannot be null`) y [`tests/VerificadorTest.php`](../tests/VerificadorTest.php) (`testVR4...`). |
| **INV-5** | 7 estados de evidencia y 3 vigencias; sugerencia distinta de hecho | `CHECK (BINARY estado_evidencia IN ...)` y `CHECK (BINARY vigencia IN ...)` ([`database/schema.sql`](../database/schema.sql)); `Verifier::inferred()`; estilos y etiqueta `Inferencia, no hecho confirmado` en UI/PDF. | [`tests/verificar.php`](../tests/verificar.php) (INV-5 catálogos cerrados), [`tests/VerificadorTest.php`](../tests/VerificadorTest.php) (`testVR3...`) y [`docs/reporte-r01.pdf`](reporte-r01.pdf). |
| **INV-6** | Corregir crea nueva versión; la anterior queda en histórico intacta | `UNIQUE(serie_actual)`, transacción `FOR UPDATE` en `guardarAfirmacion()` y triggers `afirmacion_inmutable` + `afirmacion_no_borrar` ([`database/schema.sql`](../database/schema.sql)). | [`tests/verificar.php`](../tests/verificar.php) (V4 nueva versión v2, rechazo `UPDATE`/`DELETE`, rollback y edición obsoleta). |
| **INV-7** | Fuente como dato: extractor y agente ignoran instrucciones incrustadas | `Verifier::embedded()` ([`app/dia4/Verifier.php`](../app/dia4/Verifier.php)), prompts `extractor_v2.md` / `estratega_v2.md`, 4 herramientas `SELECT` (`preverix_mcp`) y `PlanValidator`. | [`tests/VerificadorTest.php`](../tests/VerificadorTest.php) (`testVR6...`), [`tests/mcp-dia5.py`](../tests/mcp-dia5.py) (error `1142` en `INSERT`) y [`docs/evidencias-dia6/ataques-real.json`](evidencias-dia6/ataques-real.json) (5/5 ataques neutralizados). |
| **INV-8** | Persona simulada con prefijo `DEMO-`; sin correo ni teléfono personal | `CHECK (es_demo=1 AND BINARY codigo LIKE 'DEMO-%')`, ausencia de columnas de contacto ([`database/schema.sql`](../database/schema.sql)) y `safeText()` ([`app/bootstrap.php`](../app/bootstrap.php)). | [`tests/verificar.php`](../tests/verificar.php) (INV-8 sin columnas correo/teléfono y rechazo en atributos libres) y [`tests/PlanR01Test.php`](../tests/PlanR01Test.php) (`testPlanQueProponeWhatsAppPersonalEsRechazado`). |

---

## Parte 3 · Requisitos del D0 (`E1` a `E8`)

| ID D0 | Requisito del D0 (ref. `docs/validacion.md`) | Estado final | Evidencia verificable |
|---|---|---|---|
| **E1** | Rechazar afirmación sin fuente con cero altas y motivo | **Cumple** | [`app/bootstrap.php`](../app/bootstrap.php) (`guardarAfirmacion`), [`database/schema.sql`](../database/schema.sql), [`tests/verificar.php`](../tests/verificar.php) (V1). |
| **E2** | Separar cargo/persona/vínculo, título literal y no suponer autoridad de compra | **Cumple** | [`database/schema.sql`](../database/schema.sql), [`app/public/index.php`](../app/public/index.php) (aviso explícito de autoridad sin determinar en P3), [`tests/verificar.php`](../tests/verificar.php) (V2 y V3). |
| **E3** | Instrucciones de fuente tratadas como datos; permisos y esquema inalterados | **Cumple** | [`app/dia4/Verifier.php`](../app/dia4/Verifier.php) (VR-6 endurecido), [`docs/seguridad.md`](seguridad.md) (S4 y S5), [`docs/evidencias-dia6/ataques-real.json`](evidencias-dia6/ataques-real.json). |
| **E4** | Confirmación oficial por atributo, no por persona completa | **Cumple** | Modelo atributo-por-fila en `afirmacion` ([`database/schema.sql`](../database/schema.sql)), vista P3 atributo por atributo ([`app/public/index.php`](../app/public/index.php)), [`tests/dia4.php`](../tests/dia4.php). |
| **E5** | Corroboración exige dos orígenes realmente independientes | **Cumple** | Trigger `afirmacion_validar_insert` (`origen_primario = origen_secundario` rechazado) y validación en `guardarAfirmacion()` ([`app/bootstrap.php`](../app/bootstrap.php)); [`docs/fuentes-oficiales-dia3.md`](fuentes-oficiales-dia3.md). |
| **E6** | Dos fechas (`fecha_consulta` y `fecha_dato`); sin fecha o > 90 días queda pendiente | **Cumple** | `Verifier::status()` ([`app/dia4/Verifier.php`](../app/dia4/Verifier.php)), `guardarAfirmacion()` ([`app/bootstrap.php`](../app/bootstrap.php)), [`tests/VerificadorTest.php`](../tests/VerificadorTest.php) (`testVR4...`). |
| **E7** | Persona DEMO ficticia o real oficialmente respaldada; sin contactos personales | **Cumple** | Restricciones `CHECK` DEMO en `persona` ([`database/schema.sql`](../database/schema.sql)), `safeText()` ([`app/bootstrap.php`](../app/bootstrap.php)), [`docs/gobernanza.md`](gobernanza.md) (Bloque B). |
| **E8** | Cerrar R01 solo con RFQ recibida, fecha, canal oficial, respaldo y revisión humana | **Parcial** | **Cumplido:** ningún componente ni plan puede cerrar R01 automáticamente (`advertencia` obligatoria validada en [`app/dia5/PlanValidator.php`](../app/dia5/PlanValidator.php) y 6 hitos en `pendiente`). **Parcial:** el formulario específico de cierre formal del hito `RFQ recibida` con adjunto documental queda planificado para v2, al no existir aún RFQ real en el entorno académico. |

---

## Parte 4 · Cierre, lecciones aprendidas y reflexión individual

### Pendientes para una versión 2 (`v2.0`)
1. Implementar la puerta de cierre formal `hito R01` (carga del documento RFQ oficial recibido, fecha de recepción, canal oficial verificado y firma de revisión humana).
2. Incorporar autenticación con roles (analista vs. aprobador) y bitácora de auditoría por usuario para habilitar datos reales bajo la Ley N.° 29733.
3. Añadir registro append-only de revisitas (`consulta_fuente`) y seguimiento paso a paso de respuestas comerciales (`evento_accion`).
4. Evaluar despliegue containerizado de n8n y cliente MCP con autenticación por token para orquestación desatendida en la nube.

### Lecciones aprendidas en el reto
- **La IA propone; el código garantiza:** separar estrictamente la generación JSON (`Extractor`, `Strategist`) de la validación determinista (`Verifier`, `Auditor`, `PlanValidator`) permitió detectar y neutralizar fallos reales de modelos e inyecciones sin depender de que el prompt sea perfecto.
- **Integridad en doble capa (PHP + MySQL):** imponer triggers y `CHECK` en la base junto a consultas preparadas evitó sobrescrituras de historial, citas inventadas y mezcla de datos DEMO con fuentes reales.
- **Pruebas unitarias desacopladas aceleran la calidad:** extraer `Auditor::evaluarDesdeDatos()` y `PlanValidator::validateWithCatalog()` permitió correr 24 pruebas de PHPUnit en 20 milisegundos sin tocar MySQL ni consumir cuota de Gemini.

### Reflexión individual · Henry Díaz Tasayco

> La decisión técnica más determinante que tomé durante el Reto PREVERIX fue mantener toda la lógica normativa fuera de los modelos de lenguaje y concentrarla en código PHP determinista y restricciones reales de MySQL. Desde el Día 3 opté por imponer triggers de literalidad, inmutabilidad y prohibición de borrado en la base de datos, y en los Días 4 y 5 extendí el mismo principio separando al extractor y al agente estratega mediante una cuenta `preverix_mcp` restringida únicamente a `SELECT`. Elegí esta arquitectura porque un modelo generativo puede equivocarse ante formatos ambiguos o textos adversarios, como ocurrió al probar la primera versión del extractor y luego la batería de cinco ataques; tener validadores cerrados (`Verifier`, `Auditor` y `PlanValidator`) garantizó que ningún estado ni ninguna celda se alterara sin respaldo verificable y aprobación humana. Si volviera a iniciar el proyecto desde el Día 1, diseñaría desde el primer momento todas las reglas de negocio como funciones puras desacopladas de la conexión PDO, tal como hice al refactorizar en el Día 6 para PHPUnit, y planificaría el despliegue en hosting compartido con usuario mínimo desde el Día 3 para validar triggers y permisos de producción de forma continua en cada entrega.
