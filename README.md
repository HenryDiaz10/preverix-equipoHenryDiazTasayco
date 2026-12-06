# PREVERIX · Día 2 · Especificación del PMV

**Equipo:** Henry Díaz Tasayco, modalidad individual.

**Integrante y responsable de todos los archivos:** Henry Díaz Tasayco.

**Curso:** Inteligencia Artificial, VI ciclo, 2026-II, Universidad Nacional de Cañete.

**Docente:** Dra. Amanda Durán Carhuamaca.

## PMV en cinco líneas

1. PREVERIX organiza el ingreso comercial de un proveedor de FRP/PRFV a Minera Las Bambas.
2. Conserva un expediente con cargos, personas, vínculos y afirmaciones respaldadas por fuentes, fechas y estados.
3. Muestra un directorio y mapa funcional y usa IA para proponer extracciones sometidas a revisión.
4. Audita vacíos de una matriz de nueve celdas y propone un plan R01 con pertinencia y confianza separadas.
5. Registra acciones y exporta PDF; R01 termina solo con una RFQ recibida oficialmente y revisada, sin garantizar venta.

## Documentos de la entrega

| Documento | Contenido |
|---|---|
| [D0](docs/D0.pdf) | Documento del Día 1 proporcionado como base, conservado sin cambios. |
| [Producto](.kiro/steering/product.md) | Usuario, seis componentes, exclusiones y decisiones del D0. |
| [Tecnología](.kiro/steering/tech.md) | PHP/MySQL/XAMPP, frontend sin frameworks, Gemini, MCP Python y n8n. |
| [Estructura](.kiro/steering/structure.md) | Carpetas futuras y convenciones de nombres. |
| [Reglas](.kiro/steering/reglas-preverix.md) | Seis reglas, política de datos, estados y ocho invariantes. |
| [Requisitos](.kiro/specs/preverix-pmv/requirements.md) | 21 requisitos con historias y criterios EARS; E1-E8 conservados. |
| [Diseño](.kiro/specs/preverix-pmv/design.md) | C4 contexto/contenedores, modelo de datos, contratos JSON y siete pantallas. |
| [Tareas](.kiro/specs/preverix-pmv/tasks.md) | Implementación futura con dependencias y aceptación; ninguna tarea ejecutada hoy. |
| [ADR-001](docs/adr/ADR-001-fuente-obligatoria-en-aplicacion-y-base-de-datos.md) | Fuente obligatoria en aplicación y base de datos. |
| [ADR-002](docs/adr/ADR-002-versiones-inmutables-y-sustitucion-transaccional.md) | Historial y sustitución transaccional sin sobrescritura. |
| [Validación](docs/validacion.md) | Correspondencia D0, invariantes, correcciones y registro literal de IA. |
| [Exclusiones de Git](.gitignore) | `.env`, credenciales locales, dependencias y archivos operativos no versionados. |

## Cómo revisar

Leer el D0 y producto; contrastar requisitos con la tabla A de validación; seguir los ocho invariantes de la tabla B hacia criterios y controles D-01 a D-07 del diseño. Revisar los cuatro bloques de diseño y los ADR antes de comenzar tareas. GitHub representa los diagramas Mermaid directamente en el archivo Markdown.

El Día 2 entrega especificación, no una aplicación en funcionamiento. Todos los datos de los ejemplos JSON son sintéticos y están etiquetados DEMO; no son hallazgos sobre cargos, personas o canales de Las Bambas. No se han realizado búsquedas masivas ni contactos. El D0 recibido se conserva; no se afirman observaciones docentes no proporcionadas. El uso real de herramientas se declara en validación.

## Continuidad al Día 3

Seguir [tasks.md](.kiro/specs/preverix-pmv/tasks.md) en orden de dependencias. Empezar por esquema, fuentes y versiones antes de conectar IA. Las pruebas indicadas son futuras; los controles documentales de hoy no acreditan comportamiento implementado. No agregar funciones excluidas ni cambiar el stack.

## Publicación

Repositorio público; Padlet recibe solamente su enlace. Título individual sugerido: **D2 · Henry Díaz Tasayco · Especificación PREVERIX**. Descripción: **Henry Díaz Tasayco, responsable de steering, requisitos, diseño, tareas, ADR y validación.** Si el docente asigna un número de equipo, sustituir el identificador individual por ese número.

La guía del Día 2 fija las 10:00 p. m. y califica el último commit anterior al cierre. Comprobar acceso público en incógnito y publicar antes del plazo. No incluir claves de API ni `.env` en archivos o historial. Los commits registran etapas reales y fechas reales.
