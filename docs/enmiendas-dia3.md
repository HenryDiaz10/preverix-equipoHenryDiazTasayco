# Enmiendas del diseño para el Día 3

Fecha: 2026-12-06, America/Lima. Responsable del trabajo: Henry Díaz Tasayco. Implementación asistida por Codex Desktop. Fuente normativa: Documento 3, secciones 2–7. No se recibieron observaciones docentes adicionales en esta sesión.

El diseño del Día 2 abarca el PMV de varios días. Este perfil delimita lo construido hoy. Sus decisiones prevalecen para `database/schema.sql`, `database/seed.sql` y `app/`; las capacidades futuras conservan su especificación original.

| ID | Antes | Implementación Día 3 | Razón |
|---|---|---|---|
| D3-01 | Nueve entidades principales ampliadas con múltiples tablas auxiliares. | Nueve tablas exactas: organizacion, fuente, cargo, persona, vinculo, afirmacion, expediente, celda_matriz y accion. | Entrega núcleo acotada y reproducible en dos SQL; auxiliares del PMV completo siguen pendientes. |
| D3-02 | Estados como tablas de catálogo y FK. | `afirmacion.estado_evidencia` y `vigencia`, NOT NULL con CHECK y siete/tres valores exactos. | Mecanismo explícito de INV-5 en Documento 3. |
| D3-03 | Alias en tabla auxiliar; sujeto tipado en tabla auxiliar. | Alias ES/EN en organización, respaldados por afirmaciones. Sujeto mediante tres FK nullable en afirmación y CHECK exactamente una no nula. | Mantener nueve tablas e integridad referencial real sin ID polimórfico arbitrario. |
| D3-04 | Familias N:M, sedes y autoridad con auxiliares. | Una familia y nivel por cargo, valores cerrados del D0. Sede/autoridad se muestran sin determinar. | Los diez cargos DEMO no necesitan varias familias. N:M, sedes y autoridad quedan pendientes; no se infieren datos. |
| D3-05 | Personas reales excepcionalmente admisibles con respaldo oficial. | Persona exclusivamente DEMO con código y nombre evidentemente ficticio; DB lo exige. Cargos, vínculos, fuentes y afirmaciones simuladas también llevan código DEMO-. | Regla más estricta del Día 3. |
| D3-06 | Expediente sin país explícito en el diccionario; una ficha del caso. | Campo `pais` obligatorio. Crear o editar fichas del mismo cliente, con nueve celdas y seis acciones por ficha. No se añade multicliente. | P1 exige crear y editar y validar país, cliente, oferta y objetivo. |
| D3-07 | Siete pantallas del PMV completo. | P1 expediente; P2 directorio; P3 detalle/evidencia/historial; P4 registrar/corregir. | Correspondencia exacta del Documento 3; P4 de hoy no es el extractor futuro. |
| D3-08 | Migraciones y múltiples seeds; `.env`. | `schema.sql`, `seed.sql`, `app/config.example.php` y `config.local.php` ignorado. Raíz pública `app/public`. | Instalación del Día 3 sin exponer configuración. |
| D3-09 | Versionado D-05 con metadatos de sucesora y procedimientos/permisos por implementar. | `serie_id`, `version`, `anterior_id`, `es_historico`; UNIQUE de versión y actual; trigger bloquea cambios de contenido y DELETE. PHP usa transacción, FOR UPDATE y versión esperada. | INV-6 demostrado en SQL y aplicación, sin prometer permisos/procedimientos no instalados. La DB permite la marca histórica; la aplicación garantiza sustitución atómica. |
| D3-10 | Respaldos múltiples, atestación y revisitas en auxiliares. | Fuente primaria y secundaria opcional en afirmación, ambas FK. Corroboración exige dos orígenes diferentes y explicación; PHP comprueba cita en ambas. Validación de usuario se explica en razonamiento, autor y motivo de versión. Fuentes citadas inmutables. | Preservar un respaldo adicional sin añadir tablas; historial de revisitas y atestación independiente completa siguen pendientes. |
| D3-11 | Acciones vinculadas a plan generado, canal y seguimiento. | Seis acciones por expediente, responsable, fecha prevista, estado pendiente y motivo de planificación académica. | Hoy se siembran los hitos, sin simular gestión real, cierre de R01, IA ni seguimiento completo. |

Campos de afirmación: código, organización/cargo/persona (exactamente uno), atributo de lista cerrada, valor, fuente primaria/secundaria, cita literal, localizador, fecha del dato, evidencia, vigencia, serie, versión, anterior, histórico, DEMO, razonamiento, motivo, autor e instante. `serie_actual` es una columna generada única para impedir dos actuales.

Campos de fuente: código, título, referencia, autor, localizador, fragmento saneado, dos fechas, banderas DEMO/oficial y origen independiente. Las tres fuentes oficiales comparten origen Las Bambas: no se cuentan como independientes entre sí.

`es_historico` marca una versión sustituida. La vigencia `histórico` es otra dimensión y no se asigna por el mero paso de una versión a histórica. La fecha de consulta no sustituye a la fecha del dato.

Pendiente de los días siguientes: INV-7 con extractor, Gemini, MCP, n8n, auditor, mapa, plan generado, seguimiento, revisión múltiple y reporte con instantánea. El texto «PDF» en P1 conserva una decisión del D0, no afirma un exportador ya construido.
