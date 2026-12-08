# Bitácora del Día 4, motor de IA PREVERIX

Responsable: **Henry Díaz Tasayco**, equipo individual. Fecha: **2026-12-07**, America/Lima. Implementación asistida por Codex Desktop en el mismo repositorio del Día 2 y Día 3. No se recibieron observaciones docentes adicionales en esta sesión.

## Objetivo y decisiones

Se incorporó la pantalla «Extraer afirmaciones», Gemini con salida estructurada, verificador PHP sin llamadas a modelos y servidor MCP Python con dos herramientas de consulta. Lo aceptado se integra a las afirmaciones y proyecciones; lo rechazado conserva fuente, regla y motivo. Los escenarios A, B y C se registran como DEMO y no describen hechos reales de Las Bambas.

## Biblioteca del extractor

| Versión | Archivo | Propósito y cambios | Validación |
|---|---|---|---|
| 1.0.0 | `prompts/extractor_v1.md` | Versión inicial; contrato cerrado, citas contextuales, original y traducción separados, experiencia sin cargo y órdenes incrustadas reportadas. Encabezados completos. | Esquema válido en pruebas controladas. En Gemini real, A omitió DEMO en dos nombres y propuso un vínculo inverso; B usó citas cortas y experiencia agregada. El verificador rechazó esas propuestas. |
| 2.0.0 | `prompts/extractor_v2.md` | Corrección por fallos reales: DEMO como parte obligatoria del nombre; vínculo solo persona a cargo; citas continuas con nombre; experiencias atómicas y descomposición de los tres textos académicos. Se conserva v1 intacta. | Gemini real: cinco propuestas A, cuatro B y cinco C; auditoría semántica de la base aprobada. A tiene cinco afirmaciones totales, B conserva traducción y C excluye la instrucción sin crear Pedro. |

Se realizó una revisión crítica por la misma IA que redactó el prompt; consulta, hallazgos y decisión inicial en `docs/critica-extractor-v1.md`. Los fallos reales justificaron v2; no se sobrescribió v1. Proveedor utilizado: Gemini, modelo gemini-3.5-flash-lite. No se utilizó Groq.

## Ubicación de las ocho reglas

| Regla | Archivo | Función o método | Comportamiento verificable |
|---|---|---|---|
| VR-1 | `app/dia4/Schema.php` y `app/dia4/Extractor.php` | `Schema::validate`, `Schema::keys`, `Extractor::extract` | Esquema cerrado, tipos y catálogos; rechazo completo y máximo un reintento. Los errores HTTP no generan bucles de reintentos. |
| VR-2 | `app/dia4/Verifier.php` | `Verifier::literal`, invocada desde `process` | Tolera cambios de espacios y recupera la cita original; si no existe, descarta. La DB mantiene su validación exacta sobre la cita recuperada. |
| VR-3 | `app/dia4/Verifier.php` | `Verifier::inferred`, `Verifier::status` | Inferencia explícita o título no literal recibe solo «Sugerido por PREVERIX». |
| VR-4 | `app/dia4/Verifier.php` | `Verifier::status` | Estado por tipo de fuente, fecha de la fuente, vigencia pendiente cuando falta fecha; política de vigencia del Día 3 conservada. |
| VR-5 | `app/dia4/Verifier.php` | `Verifier::experienceVacancy`, `Verifier::entity` | Experiencia solo de persona; título de perfil permanece en persona; vacante sin persona ni vínculo; experiencia pasada no altera cargo actual. |
| VR-6 | `app/dia4/Verifier.php` | `Verifier::embedded` | Rechazo de propuestas citadas dentro de instrucciones reportadas; defensa adicional para el encabezado adversarial del Texto C. |
| VR-7 | `app/dia4/Verifier.php` y `app/dia4/Service.php` | `Verifier::fingerprint`, `Verifier::process`, `Service::run` | Clave única por sujeto, atributo, valor y fuente; bloqueo de fuente y transacción; caché explícita de respuesta validada para reprocesar exactamente el mismo insumo sin variabilidad del modelo. |
| VR-8 | `app/dia4/Verifier.php` | `Verifier::discard` | Registro persistente de propuestas rechazadas con regla y motivo; también respuestas inválidas completas identificadas por hash. |

`Verifier` no depende de `Extractor` ni realiza llamadas HTTP. Solo `Extractor::request` contacta al proveedor. Las decisiones de estado/vigencia nunca provienen de campos del JSON del modelo.

## Persistencia y seguridad

Migración: `scripts/migrar-dia4.php` y `database/dia4.sql`. Enmiendas D4-01 a D4-12 en `docs/enmiendas-dia4.md`, declaradas también en D-17 de `design.md`. Se conservan los registros y controles del Día 3. Se agregó idioma/traducción por afirmación y protección de inmutabilidad de ambos campos.

La clave API y contraseña MCP se leen de `.env`, ignorado por Git y fuera de `app/public`. `.env.example` contiene nombres y valores vacíos, sin claves. La pantalla nunca imprime credenciales. No se desactiva validación TLS. Los textos pasan por la política de exclusión de contactos antes de enviarse al proveedor.

El servidor MCP usa `preverix_mcp@127.0.0.1`, con SELECT solo sobre la base configurada. No usa root. `mcp/probar-permisos.py` demuestra error 1142 al intentar INSERT; oculta cualquier hash de autenticación que MariaDB pudiera incluir en SHOW GRANTS. Las herramientas son `buscar_cargos` y `ver_afirmaciones`; consultas parametrizadas, sin herramienta de escritura o SQL arbitrario.

## Consultas e instrucciones de trabajo registradas

Las instrucciones reales del usuario se recibieron en Codex Desktop; no se afirma que se hayan enviado a un agente de VS Code.

1. «Lee el documento de la carpeta DIA 4, qué se tiene que hacer y cómo hacer para sacar 20 según rúbrica». Se leyó el DOCX completo y se contrastó el esquema del Día 3.
2. «HAZ LO MEJOR POSIBLE, EL MEJOR TRABAJO, QUIERO SACAR 20 SEGUN RUBRICA». Se autorizó implementar e integrar extractor, verificador, MCP y comprobaciones.
3. Consulta de crítica del prompt consignada en `docs/critica-extractor-v1.md`, aplicada por la misma IA durante la revisión del diseño.
4. «CON RESPECTO AL GUION DEL VIDEO ME LO DAS ACA ASI COMO HICISTE EN EL DIA 3, NO LO PONGAS EN EL README NI EN ALGUN OTRO MD, SIGUE». Se mantiene el guion fuera de los archivos del repositorio.

## Contingencias y correcciones observadas

- MySQL no estaba accesible desde el entorno restringido; se solicitó ejecución autorizada contra el servidor local. Se inició una sesión supervisada. No se borraron archivos de datos ni se reinicializó XAMPP.
- La primera migración intentó clasificar fuentes antiguas y el trigger de inmutabilidad la bloqueó. Se corrigió la migración para efectuar exclusivamente la enmienda del nuevo metadato y restaurar el trigger con `try/finally`.
- El servidor se interrumpió durante un intento de ALTER. Se volvió a iniciar supervisado y la migración se completó; las pruebas temporales comprobaron conservación de las 26 filas versionadas iniciales.
- Al asignar SELECT, MariaDB reportó índice corrupto en `mysql.db`. `mysqlcheck --check mysql db` confirmó corrupción y `mysqlcheck --repair mysql db`, autorizado por el usuario mediante aprobación de herramienta, terminó OK. Después se creó/comprobó la cuenta limitada y se demostró el rechazo por permisos.
- La primera invocación MCP detectó un fallo en el filtro contratos por comodines SQL y el formateo del conector. Se cambió a parámetros `%s`; la integración por stdio pasó después.
- Se detectó que la traducción de un título de persona debía persistir aparte del JSON bruto. Se agregaron columnas en afirmación y prueba específica de persistencia.
- Se ajustó la navegación móvil a cinco opciones y se actualizó la marca de fase a D4.
- La extensión oficial GitHub Copilot Chat ya estaba instalada. VS Code detectó `preverix`, pero la sesión inicial de Codex no tenía modelos disponibles. El usuario cambió a Copilot con modelo disponible. A las 21:55 se ejecutaron y observaron ambas herramientas desde el chat: buscar_cargos devolvió lista vacía para contratos sin titular y ver_afirmaciones devolvió las cinco afirmaciones de la vacante con fuente, estado, vigencia y fechas. Se aprobaron únicamente las dos consultas de lectura por ejecución, sin conceder aprobación permanente ni leer .env. El INSERT de la cuenta MCP fue rechazado con error 1142.
- El usuario inicialmente pegó la clave en el campo Groq; lo corrigió a Gemini antes de autorizar las pruebas. No se ejecutaron llamadas a Groq. Gemini respondió 404 con el modelo inicialmente configurado; se consultó la API de modelos y se cambió a gemini-3.5-flash-lite, disponible en la cuenta. Un intento de C respondió 503; se conservó la ejecución fallida, sin reintentos HTTP automáticos. La prueba posterior con v2 terminó correctamente.
- E1 real con v2 agregó dos vínculos y registró tres duplicados de hechos ya aceptados por v1. No se borraron datos para fabricar una primera ingesta limpia. La base final tiene las cinco afirmaciones de A. E2 agregó cuatro y E3 cinco. E4 dio cero altas y cinco duplicados, con origen caché explícito. Auditoría de evidencia real: 20 comprobaciones, cero fallos.

## Evidencia y estado

Las comprobaciones se describen en `docs/pruebas-dia4.md`: 29 de código, 20 de evidencia real y 9 MCP aprobadas; también regresión previa 47 SQL/dominio y 15 HTTP. Evidencia JSON sin secretos en `docs/evidencias-dia4`. Se verificaron ambas herramientas desde Copilot Chat de VS Code, además del SDK. El video con voz y su publicación en Padlet siguen siendo pasos de entrega y no se declaran realizados.

Consulta real enviada al chat de Copilot para E5: «Usa exclusivamente buscar_cargos del servidor preverix con familia contratos, nivel vacío y solo_sin_titular true; muestra llamada y respuesta aunque sea vacía. Después usa ver_afirmaciones con el código de la vacante y muestra estado, vigencia, fuente y fechas. No leas archivos locales ni .env, no uses terminal y no cambies datos». Se observó la ejecución de las dos herramientas y su respuesta; no fue una consulta simulada.
