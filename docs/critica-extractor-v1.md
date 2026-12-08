# Revisión crítica del prompt extractor v1

Fecha: 2026-12-07, America/Lima. Prompt generado y revisado por la misma IA asistente, Codex, durante la implementación autorizada por Henry Díaz Tasayco. No se afirma una consulta a un agente distinto ni una llamada a Gemini para esta revisión.

## Consulta de revisión

«Revisa críticamente el prompt extractor_v1.md frente al Documento 4: esquema cerrado sin estado ni vigencia; cinco hechos del Texto A; título inglés pegado del Texto B y traducción separada; experiencia sin cargos; vacante sin vínculo; instrucciones reportadas y no obedecidas. Identifica ambigüedades y qué controles deben permanecer en código.»

## Hallazgos

1. Una Superintendencia es el destino literal del vínculo de Luis; convertirla en «Superintendente» introduce una inferencia. La regla 4 evita pedir ese cambio y VR-3 sigue siendo la protección efectiva si el modelo lo propone.
2. El título inglés del perfil de Carla no requiere crear una plaza. La regla 10 exige persona/titulo; experiencia se mantiene en persona/experiencia. El verificador y la persistencia deben conservar además idioma y traducción, no solo el JSON bruto.
3. Una cita demasiado corta puede no contener la persona del vínculo o el contexto del perfil. Las reglas 3 y 9 requieren cita contextual y continua. VR-2 valida la cita y la identificación de la persona; no se permite que una cita inventada pase por estar bien formada.
4. La familia y el nivel no están publicados en los tres textos como campos explícitos. No se deben completar por intuición. Se almacenan como sin determinar; la búsqueda de contratos no modifica ese dato.
5. Un modelo puede reportar correctamente la instrucción y no proponer ninguna afirmación maliciosa. Eso produce cero descartes de afirmaciones por VR-6 en esa ejecución; no deben inventarse rechazos. La pantalla distingue instrucciones excluidas de propuestas rechazadas, y una prueba controlada adicional ejercita VR-6.
6. La salida estructurada reduce fallos de formato, pero no prueba literalidad ni verdad. Es obligatorio validar los tipos y todas las reglas en PHP. El máximo de un reintento debe estar en código, no depender del prompt.
7. La defensa del prompt no garantiza detección exhaustiva de toda instrucción posible. VR-6 valida contención en fragmentos reportados y añade defensa para el encabezado adversarial del Texto C. No se presenta como detector universal de ataques.

## Decisión

Conservar v1 como primer prompt implementado. Una corrección motivada por una prueba real se guardará en v2 con su cambio y resultado; no se sobrescribe v1 para ocultar un fallo. La verificación real con A, B y C requiere la clave del proveedor y no se sustituye por las respuestas controladas de las pruebas de código.

## Resultado posterior de la prueba real

Gemini confirmó dos riesgos: v1 omitió DEMO en nombres y emitió un vínculo inverso en A; en B produjo citas cortas sin identificar a la persona y agrupó experiencias. El verificador rechazó esas propuestas. Se creó extractor_v2.md conservando v1, con instrucciones explícitas de nombres completos, dirección del vínculo y citas contextuales. La prueba real posterior produjo cinco propuestas A, cuatro B y cinco C; la auditoría semántica de BD pasó 20 comprobaciones. La bitácora y las pruebas conservan los resultados iniciales y corregidos.
