# Enmiendas de diseño del Día 4

Responsable: Henry Díaz Tasayco. Fecha: 2026-12-07, America/Lima. Norma: Documento 4, secciones 3–9 y rúbrica. No se recibieron observaciones docentes adicionales sobre el Día 3 en esta sesión.

Estas enmiendas corresponden al apartado D-17 de `design.md`. Conservan las nueve entidades del Día 3 y añaden soportes de extracción. La migración es `scripts/migrar-dia4.php`; importa `database/dia4.sql`. No reimportar `seed.sql` sobre la base de demostración.

| ID | Cambio concreto | Justificación |
|---|---|---|
| D4-01 | `fuente.tipo_fuente`: oficial_cliente, declaracion_profesional, tercero. | VR-4 asigna evidencia según procedencia. DEMO es otra dimensión; una fuente oficial simulada sigue siendo DEMO. |
| D4-02 | `extraccion`: proveedor, modelo, prompt, intentos, respuesta JSON, instrucciones, contadores y estado. | Trazabilidad real de cada ejecución, incluidas fallidas; sin claves ni cabeceras de autenticación. |
| D4-03 | `descarte`: ejecución, fuente, índice, regla, motivo y propuesta rechazada. | VR-8. Respuestas completas inválidas se identifican por SHA256, sin guardar su contenido potencialmente ajeno al contrato. |
| D4-04 | `ingesta_clave`: SHA256 de tipo/sujeto normalizado, atributo, valor normalizado y fuente; PK y FK a afirmación. | VR-7. Bloqueo de la fuente y transacción evitan altas duplicadas incluso con dos ingestas concurrentes de la misma fuente. |
| D4-05 | Nombres `DEMO …` admitidos además de `Persona Ejemplo …`, conservando código y bandera DEMO. | Permitir literalmente a Rosa, Luis y Carla del enunciado. No habilita personas reales. |
| D4-06 | Nuevos atributos de afirmación y mapeo `titulo` de cargo a `titulo_original`. | Preservar el contrato JSON obligatorio sin descartar sede, función, vínculo, canal o experiencia. Un título de perfil se guarda en la persona. |
| D4-07 | Idioma original y traducción separados también en afirmación. Se amplía el trigger de inmutabilidad a estos campos. | Carla no necesita un cargo creado para conservar su original inglés y su traducción. |
| D4-08 | Organización DEMO separada con código `DEMO-ORG-D4`, bandera y dominio reservado `demo.invalid`. | El canal simulado no se atribuye como hecho real a Las Bambas. El trigger comprueba también la condición DEMO de organización. |
| D4-09 | Familia/nivel del cargo se admiten como «Sin determinar». Los filtros incorporan Contratos. | No inferir jerarquía o familia a partir de títulos. La búsqueda MCP de contratos amplía coincidencias textuales sin alterar datos. |
| D4-10 | VR-2 recupera el fragmento original usando espacios flexibles y guarda la cita exacta encontrada. | Cumplir normalización de espacios manteniendo el trigger de literalidad exacta y el texto fuente intactos. |
| D4-11 | El contrato de salida del extractor del Día 2 se sustituye, para esta fase, por el esquema cerrado del Documento 4. | El JSON del modelo no contiene estado sugerido ni vigencia. Ambos se asignan en PHP. |
| D4-12 | Usuario MCP dedicado, SELECT únicamente; stdio y dos herramientas sin SQL libre. | Aislar acceso de agentes del Día 5 sin usar root. |

La migración amplía restricciones de forma explícita, no desactiva validaciones globales. Para clasificar fuentes oficiales preexistentes, suspende y restablece el trigger de fuente en un bloque `try/finally`, cambiando exclusivamente el nuevo metadato de tipo; no cambia sus textos, referencias ni fechas. MariaDB/MySQL ejecutan DDL con commits implícitos: realizar copia de seguridad antes de aplicar en un entorno compartido; el procedimiento no se presenta como una transacción DDL atómica.

La política de 90 días para «vigente con evidencia» se conserva del Día 3. Por eso el Texto A conserva evidencia confirmada en su escenario DEMO, pero su fecha 2026-08-12 deja vigencia pendiente al ejecutar en diciembre. El estado de evidencia y la vigencia son dimensiones separadas.
