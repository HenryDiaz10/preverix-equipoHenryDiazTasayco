# Ficha de gobernanza y datos · PREVERIX v1.0

Responsable: **Henry Díaz Tasayco**, equipo individual. Fecha: **2026-12-09**, America/Lima.
Documento de cierre del Día 6 (extensión ≤ 2 páginas), específico para el PMV PREVERIX sobre el caso comercial FRP/PRFV hacia Minera Las Bambas S.A. (Perú).

---

## A. Finalidad y usuarios

- **Para qué sirve:** PREVERIX organiza, audita y documenta la inteligencia comercial previa de un proveedor de productos **FRP/PRFV** (rejillas, plataformas y tuberías) que busca ingresar formalmente como proveedor en **Minera Las Bambas S.A.** siguiendo la ruta **R01** (registro, categoría, interlocutor, presentación, evaluación y primera solicitud de cotización oficial).
- **Usuario previsto:** el responsable comercial o analista de cuentas B2B que recopila fuentes públicas, revisa evidencia y aprueba planes de acción.
- **Decisiones que apoya:** priorizar qué celdas de la matriz 3 × 3 investigar primero, distinguir hechos confirmados de hipótesis sugeridas, y preparar la gestión por canales institucionales documentados.
- **Qué NO hace:** no garantiza ventas ni la emisión de una solicitud de cotización (RFQ), no realiza búsquedas masivas ni extracción en redes sociales, no infiere autoridad de compra por jerarquía y no envía correos, mensajes ni contactos automáticos a empresa o trabajadores.

## B. Datos personales y cumplimiento (Ley N.° 29733)

- **Qué guarda actualmente el PMV:** la tabla `persona` almacena únicamente un código identificador (`DEMO-...`) y un nombre manifiestamente ficticio (`Persona Ejemplo ...` o `DEMO ...`). No existen columnas de correo electrónico, teléfono personal, dirección ni documento de identidad en ninguna tabla (`database/schema.sql`), y `safeText()` en `app/bootstrap.php` rechaza correos y números telefónicos incluso dentro de textos libres o salidas de IA.
- **Por qué todos los datos personales son simulados en v1.0:** por restricción académica y principio de minimización, el reto prohíbe recolectar perfiles de personas reales o extraer redes profesionales; solo la organización cliente y sus tres enlaces públicos oficiales (`OFICIAL-01` a `OFICIAL-03`) son reales.
- **Requisitos para tratar datos personales reales en una versión futura (Ley N.° 29733, Ley de Protección de Datos Personales del Perú):**
  1. **Finalidad determinada y lícita:** declarar explícitamente el uso estrictamente comercial B2B sobre canales oficiales antes de recolectar cualquier dato.
  2. **Consentimiento o base legal aplicable:** obtener consentimiento previo, informado, expreso e inequívoco del titular, o acreditar la excepción legal pertinente (por ejemplo, fuentes de acceso público estrictamente institucionales y vinculadas al rol corporativo).
  3. **Minimización y calidad:** registrar solo el cargo y canal institucional estrictamente necesarios, manteniendo fecha del dato, vigencia y versión histórica para correcciones.
  4. **Seguridad y control de acceso:** autenticación de usuarios, cifrado en tránsito (HTTPS), registro de auditoría, separación de cuentas de base de datos sin `root` y retención limitada.
  5. **Derechos del titular (ARCO):** habilitar un flujo formal y trazable para atender solicitudes de acceso, rectificación, cancelación y oposición, sin mezclar datos personales con respaldos simulados.

## C. Uso responsable de la IA (enfoque Ley N.° 31814)

PREVERIX aplica una separación estricta entre **asistencia generativa**, **reglas deterministas en código** y **decisión humana**, alineada con el enfoque de uso responsable, transparente y supervisado de la **Ley N.° 31814** (Ley que promueve el uso de la inteligencia artificial en favor del desarrollo económico y social del país):

| Capa | Componentes concretos en PREVERIX | Rol y límite estricto |
|---|---|---|
| **Interviene la IA** | Extractor Gemini (`app/dia4/Extractor.php`), Agente Estratega R01 (`app/dia5/Strategist.php`) y nodo resumen de 5 líneas en n8n (`n8n/flujo_auditoria.json`). | Propone candidatos JSON, consulta mediante 4 herramientas `SELECT` y resume vacíos. **Nunca escribe en MySQL ni decide estados de evidencia.** |
| **Decide el código** | Reglas `VR-1`–`VR-8` (`app/dia4/Schema.php`, `Verifier.php`), Auditor de 5 estados (`app/dia5/Auditor.php`), Validador del Plan R01 (`app/dia5/PlanValidator.php`), triggers/CHECK (`database/schema.sql`) y cuenta `preverix_mcp` (`SELECT`). | Valida esquemas cerrados, literalidad de citas, vigencia de 90 días, bloqueo de inyecciones, separación pertinencia/confianza y rechazo de escrituras del agente. |
| **Decide la persona** | Pantallas P1–P4 (`app/public/index.php`), revisión en `?page=extraer` y botón «Aceptar plan» en `?page=agente`. | Selecciona fuentes oficiales, corrige evidencia generando nuevas versiones, aprueba o descarta el Plan R01 y verifica físicamente una RFQ oficial. |

## D. Matriz de riesgos y controles implementados

| Riesgo | Probabilidad | Impacto | Control real implementado en PREVERIX v1.0 |
|---|---|---|---|
| **1. Alucinación o cita inventada por la IA** | Media | Alto | `Schema::validate()` (VR-1), `Verifier::literal()` (VR-2), trigger SQL `afirmacion_validar_insert` (exige `LOCATE` literal en `fuente.texto_saneado`) y `PlanValidator::validateWithCatalog()` que rechaza cualquier código de afirmación inexistente. |
| **2. Dato desactualizado interpretado como vigente** | Alta | Medio | Separación obligatoria de `fecha_consulta` y `fecha_dato` (INV-4); `Verifier::status()` y `guardarAfirmacion()` fuerzan `vigencia pendiente` ante fecha nula o > 90 días; el versionado inmutable (`afirmacion_inmutable`) impide sobrescribir historia. |
| **3. Inyección de instrucciones (Prompt Injection)** | Media | Alto | Separación `systemInstruction`/datos, `Verifier::embedded()` (VR-6 endurecido contra órdenes ES/EN, robo de claves y WhatsApp), cuenta MySQL `preverix_mcp` solo `SELECT` (error `1142` en `INSERT`), validación de canales prohibidos en `PlanValidator` y almacenamiento de resúmenes n8n solo como dato ≤ 1000 caracteres (`api/informe.php`). |
| **4. Sesgo hacia cargos con más presencia pública o falsa exhaustividad** | Alta | Medio | El auditor (`app/dia5/Auditor.php`) mantiene `cobertura_total = false` como constante, emite literalmente *«Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos»*, incluye consultas ES/EN del D0 y conserva la etiqueta `Simulado` / `Inferencia`. |
| **5. Dependencia o caída de un proveedor de IA** | Media | Medio | Configuración desacoplada en `.env` (`AI_PROVIDER`, `GEMINI_MODEL`), máximo 2 intentos sin bucles (`Extractor.php`), caché de extracciones validadas (`extraccion.origen_respuesta = 'cache'`), auditoría 100 % independiente de IA y soporte explícito para proveedor alterno (`groq`). |

## Adenda EXF-0061: permisos por entorno y auditoría de datos

El 10 de diciembre de 2026 se verificó que la app de XAMPP local utilizaba `root`. La copia del examen ahora utiliza una cuenta exclusiva `preverix_exf0061` con SELECT/INSERT/UPDATE sobre `preverix_dia3`. La cuenta MCP mantiene SELECT. Esto no demuestra los permisos del hosting: `henryd10_app` y `henryd10_mcp` requieren una comprobación independiente mediante SHOW GRANTS de AlwaysData. Los informes de configuración se separan por entorno y fecha; sus exportaciones omiten hashes de autenticación.

VR-9 en `app/dia4/Verifier.php` rechaza y registra cualquier candidato con correo o patrón telefónico en valor o cita. El contacto `demo.exf-0061@correo-personal.pe` y el teléfono enmascarado del examen son ejemplos ficticios: se conservan únicamente como contenido de la fuente DEMO y evidencia de prueba, sin crear contactos ni habilitar envíos. `Service::validateSourceText()` no permite por esa excepción otros correos reales. La respuesta cruda del modelo y las propuestas descartadas siguen siendo entradas no confiables, no hechos aceptados. **No se debe equiparar ausencia de columnas de contacto con ausencia de texto de contacto en los registros de auditoría.** Antes de procesar datos reales, es necesario limitar acceso a esas trazas y definir borrado/retención conforme a la finalidad y obligaciones aplicables; el PMV actual no acredita ese tratamiento.

La interfaz pública no tiene autenticación ni roles y no está aprobada para datos reales o comunicaciones comerciales automáticas. CSRF y una cuenta SQL mínima no sustituyen autenticación. La fuente del examen permite demostrar el flujo académico; pasar a un uso real exige autenticación, autorización por rol y protección de registros de auditoría. El código del examen no implementa esas funciones ni declara resuelto ese límite.

La revisión de la fuente nueva también mostró límites de los validadores: literalidad no garantiza que una ubicación sea una función; un código AF existente no prueba que una cita justifique una recomendación. El Plan R01 #4 se conserva como propuesta no aceptada y sus insuficiencias se registran en `docs/examen-final/respuestas.md`. La aprobación humana debe revisar esa relación semántica antes de ejecutar acciones.

## E. Límites conocidos del PMV v1.0

1. **Datos de personas y cargos simulados:** todos los cargos y personas en el directorio llevan marca `DEMO`; el PMV aún no contiene organigrama ni contactos reales de Las Bambas.
2. **Sin autenticación ni roles multiusuario:** la v1.0 está diseñada para un único responsable comercial local/académico; pasar a producción requeriría inicio de sesión, control de roles y bitácora por usuario.
3. **Cierre R01 y autoridad de compra pendientes de respaldo real:** las seis acciones base R01 siguen en estado `pendiente` sin RFQ recibida; la autoridad de compra no se modela como entidad activa en esta versión.
4. **Orquestación local:** el servidor MCP stdio (`mcp/servidor.py`) y el flujo de n8n (`n8n/flujo_auditoria.json`) operan en máquina local y no en el hosting compartido.
5. **Dependencia de carga manual de fuentes:** el sistema no navega ni monitorea automáticamente portales externos; toda fuente oficial debe ser revisada e ingresada por la persona.
