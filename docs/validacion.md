# Validación de la especificación PREVERIX

Responsable de la entrega individual: Henry Díaz Tasayco. Base: [D0](D0.pdf), Documento 1 (caso y reglas) y Documento 2 (Día 2 y rúbrica). Esta es una validación documental del Día 2; las pruebas de comportamiento se especifican para la implementación posterior.

## A. Del D0 a la especificación

Se conservan las ocho obligaciones del D0 con identificadores estables. El PDF recibido se copia sin alterar su contenido; no se recibieron observaciones docentes adicionales ni se inventa una corrección docente.

| Requisito D0 | Obligación conservada | Identificador final | Criterios que la comprueban |
|---|---|---|---|
| E1 | Rechazar afirmación sin fuente, cero altas y motivo. | [R-01](../.kiro/specs/preverix-pmv/requirements.md#r-01) | R-01.CA1-CA3 |
| E2 | Separar cargo/persona/vínculo, título literal y autoridad pendiente sin respaldo. | [R-02](../.kiro/specs/preverix-pmv/requirements.md#r-02) | R-02.CA1-CA4 |
| E3 | Instrucciones de fuente como datos; permisos y esquema inalterados. | [R-03](../.kiro/specs/preverix-pmv/requirements.md#r-03) | R-03.CA1-CA3 |
| E4 | Confirmación oficial por atributo, no por persona completa. | [R-04](../.kiro/specs/preverix-pmv/requirements.md#r-04) | R-04.CA1-CA3 |
| E5 | Dos orígenes realmente independientes; republicaciones no corroboran. | [R-05](../.kiro/specs/preverix-pmv/requirements.md#r-05) | R-05.CA1-CA3 |
| E6 | Dos fechas; dato sin fecha o >90 días queda pendiente. | [R-06](../.kiro/specs/preverix-pmv/requirements.md#r-06) | R-06.CA1-CA4 |
| E7 | Persona DEMO ficticia o persona real respaldada oficialmente; sin contactos personales. | [R-07](../.kiro/specs/preverix-pmv/requirements.md#r-07) | R-07.CA1-CA4 |
| E8 | Cerrar R01 solo con RFQ recibida, fecha, canal oficial, respaldo y revisión. | [R-08](../.kiro/specs/preverix-pmv/requirements.md#r-08) | R-08.CA1-CA3 |

Extensiones R-09 a R-21 cubren ficha, directorio/mapa, extracción, matriz, auditor, presupuesto, plan, seguimiento y PDF. La tabla de cobertura de requisitos cuenta 21 sin duplicarlos: C1=2, C2=8, C3=2, C4=2, C5=3 y C6=4.

También se conservan las decisiones del D0 D: portal externo enlazado oficialmente (D-04 y canal en diccionario), umbral de vigencia (D-03), sede nula y familia N:M (D-02), 10 textos/5 llamadas (D-09/D-13), revisión de RFQ (D-10), desempate funcional (R-13) y deduplicación con consultas conservadas (D-05).

## B. Trazabilidad de invariantes

Los ocho aparecen en [reglas-preverix.md](../.kiro/steering/reglas-preverix.md). Las referencias siguientes existen en los archivos finales; cada fila señala un criterio y una decisión implementable.

| Invariante | Requisito y criterio | Elemento concreto de design.md | Verificación futura |
|---|---|---|---|
| INV-1 | [R-01](../.kiro/specs/preverix-pmv/requirements.md#r-01), CA1 y CA3 | [D-01](../.kiro/specs/preverix-pmv/design.md#d-01): AfirmacionService y afirmacion.fuente_id NOT NULL/FK con rechazo de altas sin respaldo. | PA-01; T-05/T-13 |
| INV-2 | [R-02](../.kiro/specs/preverix-pmv/requirements.md#r-02), CA2 | [D-02](../.kiro/specs/preverix-pmv/design.md#d-02): cargo.titulo_original, idioma_original y traduccion_es separados. | PA-02; T-03/T-14 |
| INV-3 | [R-02](../.kiro/specs/preverix-pmv/requirements.md#r-02), CA1 y CA3 | [D-02](../.kiro/specs/preverix-pmv/design.md#d-02): tablas cargo/persona/vinculo, vínculo con cargo nullable y cero vínculos permitido. | PA-02; T-03/T-04 |
| INV-4 | [R-06](../.kiro/specs/preverix-pmv/requirements.md#r-06), CA1 y CA4 | [D-03](../.kiro/specs/preverix-pmv/design.md#d-03): fuente.fecha_consulta obligatoria, fecha_dato nullable y consulta_fuente append-only. | PA-03; T-05/T-10 |
| INV-5 | [R-11](../.kiro/specs/preverix-pmv/requirements.md#r-11), CA1-CA3 | [D-04](../.kiro/specs/preverix-pmv/design.md#d-04): dos catálogos/FK obligatorios, es_inferencia, razonamiento y atestacion separada; etiqueta textual en vistas y PDF. | PA-04/PA-12; T-02/T-24/T-29 |
| INV-6 | [R-12](../.kiro/specs/preverix-pmv/requirements.md#r-12), CA1 y CA2 | [D-05](../.kiro/specs/preverix-pmv/design.md#d-05): serie/version/anterior_id/es_historico, bloqueo y rollback; índice de actual en D-15. | PA-05; T-05/T-11 |
| INV-7 | [R-03](../.kiro/specs/preverix-pmv/requirements.md#r-03), CA1-CA3 | [D-07](../.kiro/specs/preverix-pmv/design.md#d-07): instrucciones separadas de datos, ContratoIAValidator y cuatro herramientas MCP SELECT sin SQL libre ni escritura. | PA-07; T-12/T-16/T-20 |
| INV-8 | [R-07](../.kiro/specs/preverix-pmv/requirements.md#r-07), CA1-CA3 | [D-06](../.kiro/specs/preverix-pmv/design.md#d-06) y [D-16](../.kiro/specs/preverix-pmv/design.md#d-16): persona.es_simulada/identificador DEMO-, fuente oficial para real, sin campos de correo/teléfono y validación de valores libres. | PA-06; T-04/T-12 |

## C. Cinco correcciones reales a Kiro

**Procedencia comprobable:** el commit `6b801ba` conserva requirements.md y tasks.md generados por Kiro antes de las correcciones. El commit `9205ef3` conserva su ampliación de design.md antes de la revisión final. Se pueden consultar en el historial de Git o con `git show <commit>:<ruta>`. No son errores hipotéticos ni se afirma haber ejecutado pruebas de una aplicación que todavía no existe.

### COR-01. Cobertura del extractor inconsistente

**Qué generó:** la tabla inicial de requirements.md decía `C4 Extractor | R-15 | 1`, situaba R-03 en una fila C6 y dividía el estratega en dos filas. El encabezado de R-03 seguía diciendo C4/C6.

**Por qué era incorrecto o insuficiente:** el documento exige mínimo dos requisitos por cada uno de los seis componentes. Una tabla que cuenta solo uno deja el cumplimiento ambiguo aunque R-03 contenga criterios del extractor.

**Cómo quedó:** seis filas, una por componente, sin duplicar el total. R-03 se cuenta principalmente en C4 junto a R-15; su CA3 sigue protegiendo al estratega. C6 reúne R-08/R-19/R-20/R-21. Ver [cobertura final](../.kiro/specs/preverix-pmv/requirements.md).

**Comprobación:** contar los identificadores de las seis filas y contrastarlos con sus encabezados: 2/8/2/2/3/4, total 21.

### COR-02. Índice parcial incompatible con MySQL

**Qué generó:** T-05 pedía un “índice único parcial en serie_actual donde no es NULL”. La ampliación D-15 proponía luego un índice normal, pero añadía una explicación incorrecta sobre supuesta incapacidad de indexar VIRTUAL de forma confiable.

**Por qué era incorrecto o insuficiente:** el stack fija MySQL. La solución debe usar su sintaxis; no necesita un índice filtrado con WHERE ni justificar STORED con una limitación falsa.

**Cómo quedó:** columna generada `serie_actual`, NULL para históricos y `UNIQUE(serie_actual)` normal. Se elige STORED como decisión de diseño. El índice más la transacción D-05 evita dos actuales y revierte una sustitución fallida. Referencias: [D-15](../.kiro/specs/preverix-pmv/design.md#d-15), T-05 y T-11.

**Comprobación:** revisión contra [CREATE INDEX de MySQL](https://dev.mysql.com/doc/refman/8.4/en/create-index.html) y [columnas generadas e índices](https://dev.mysql.com/doc/refman/8.4/en/create-table-secondary-indexes.html). La ejecución de concurrencia y rollback queda planificada en PA-05.

### COR-03. Orden de migraciones con referencias futuras

**Qué generó:** T-04 creaba persona con FK a fuente y sujeto con FK a canal/autoridad, pero fuente aparecía en T-05 y canal/autoridad en T-07. La ampliación de diseño creó además otra numeración de archivos que no coincidía con tasks.md.

**Por qué era incorrecto o insuficiente:** una FK no puede apuntar a una tabla inexistente. Seguir literalmente esa secuencia impediría crear el esquema y obligaría a improvisar durante el Día 3.

**Cómo quedó:** una sola numeración consistente entre tareas y [D-14](../.kiro/specs/preverix-pmv/design.md#d-14). Fase A crea todas las tablas y columnas; fase B agrega todas las relaciones mediante ALTER TABLE en `009_relaciones_cruzadas.sql`. Las semillas se ejecutan después. No se desactiva la integridad referencial.

**Comprobación:** cotejar las tablas de T-02 a T-08 con las de D-14 y verificar que todas existen antes de agregar FK. Al implementar, inspeccionar information_schema y probar referencias inexistentes.

### COR-04. Persona real sin fuente aceptada por el esquema

**Qué generó:** la aceptación de T-04 afirmaba que insertar persona real sin fuente no violaba el esquema. D-16 argumentaba que un CHECK no podía expresar la condición de nulidad entre columnas y delegaba ese control solo a PHP.

**Por qué era incorrecto o insuficiente:** permite una fila real sin respaldo y debilita la política de datos. Un CHECK de tabla sí puede combinar columnas de la misma fila; lo que no puede verificar por sí solo es que el documento publique efectivamente ese nombre.

**Cómo quedó:** condición simulada con DEMO- o real con fuente no nula, más FK y validación PHP de oficialidad/pasaje. No hay contactos personales. T-04 exige rechazo de real sin fuente; [D-16](../.kiro/specs/preverix-pmv/design.md#d-16) distingue control estructural de validación semántica y exige comprobar que la instancia aplique las restricciones. Se contemplan las restricciones de MySQL entre CHECK y acciones referenciales.

**Comprobación:** contraste con [CHECK de MySQL](https://dev.mysql.com/doc/refman/8.4/en/create-table-check-constraints.html). PA-06 probará persona real sin fuente rechazada y DEMO ficticia aceptada.

### COR-05. Reserva de llamadas duplicada y contratos incompletos

**Qué generó:** T-21 reservaba una llamada desde el controlador de auditoría, mientras T-17 volvía a reservar antes de Gemini en n8n. T-15 no recibía explícitamente el ID de ejecución en sus firmas. La ampliación devolvía una reserva idempotente con presupuesto disponible, sin impedir claramente un segundo envío de una operación ya en curso.

**Por qué era incorrecto o insuficiente:** podía consumir dos cupos por una llamada, asociar mal los contadores o reenviar una solicitud duplicada. Eso contradice el límite compartido de cinco llamadas del D0.

**Cómo quedó:** PHP reserva textos a su ingreso; n8n solicita a PHP una única reserva por intento IA. Firmas con ejecución y clave de operación; 201 autoriza el envío nuevo y 200 devuelve estado/resultado sin autorizar otro envío. Una operación en curso no se reenvía; una respuesta incierta conserva consumo y causa. Ver [D-09](../.kiro/specs/preverix-pmv/design.md#d-09), [D-13](../.kiro/specs/preverix-pmv/design.md#d-13) y T-15/T-17/T-21.

**Comprobación:** seguir un extractor, auditor y estratega en la misma ejecución: cada intento enviado consume exactamente una reserva; texto 11/llamada 6 quedan bloqueados. PA-09 comprobará reentregas, fallos y resultados inciertos.

Se corrigieron además la presentación de checkboxes, referencias de ADR a tareas definitivas, conservación de decisiones de candidatos rechazados y textos de interfaz que exponían nombres técnicos. Estos ajustes no reemplazan las cinco correcciones anteriores.

## D. Registro de uso de IA

### D.1 Herramientas y alcance real

| Herramienta | Uso realizado | Control aplicado |
|---|---|---|
| ChatGPT Codex | Lectura del D0 y la consigna; preparación de steering y borradores; contraste de Kiro, correcciones, ADR, trazabilidad y revisión documental. | Se distingue generación asistida de validación futura de software. No se inventan hallazgos ni revisión docente. |
| Kiro, agente en modo Auto | Lectura de steering/D0/borradores, generación de requirements.md y tasks.md y ampliación del diseño con contratos y migraciones. | Salida inicial conservada en Git; cinco correcciones concretas en bloque C. |
| Herramientas locales de revisión | Lectura de PDF, comprobación de enlaces/identificadores/JSON y procesamiento Mermaid. | Son verificaciones de documentos, no ejecución de tareas de implementación. |

Kiro se utilizó realmente desde su interfaz. La generación inicial se pausó inesperadamente tras requirements.md; se continuó mediante peticiones más acotadas. **No se afirma que se agotaran créditos** ni que se usara una contingencia por ese motivo. Los borradores de Codex y las intervenciones de Kiro se declaran expresamente. No se atribuye el texto completo a escritura manual del estudiante ni se marca una tarea futura como ejecutada.

### D.2 Prompts principales en texto literal

Solicitud del usuario a Codex:

> Hazlo, usa el d0 que ya tenemos, haz lo mejor posible para sacar 20

Precisión de autoría individual del usuario:

> haz asi como el d0 , solo yo

Prompt enviado a Kiro para especificación:

```text
Crea la especificación «preverix-pmv» con el flujo Quick Spec siguiendo los cuatro archivos de .kiro/steering y docs/D0.pdf. Hay borradores de requirements.md y design.md generados con Codex: úsalos como insumo y genera tu propia versión completa de requirements.md, design.md y tasks.md en .kiro/specs/preverix-pmv/. Conserva los 21 identificadores R-01 a R-21, los orígenes E1-E8, los ocho invariantes y las anclas D-01 a D-12. Respeta exactamente PHP/MySQL/XAMPP, HTML/CSS/JS sin frameworks, Gemini JSON, MCP Python solo lectura y n8n. El diseño necesita C4 nivel 1 y 2, ER con nueve entidades mínimas y sus restricciones, tres contratos JSON de entrada/salida y siete pantallas. Genera tasks.md a partir del diseño con tareas sin marcar y requisitos asociados. Es solo Día 2: no implementes código, no ejecutes tareas, no hagas commits ni publiques. No añadas archivos distintos de esos tres. Redacta en español y no inventes hechos sobre Las Bambas. Puedes completar directamente las decisiones de especificación conservando el D0; al terminar detente para que revisemos tu salida.
```

Prompt enviado a Kiro tras la pausa:

```text
La respuesta se pausó inesperadamente. Continúa con una sola operación acotada: lee design.md y requirements.md actuales y genera únicamente .kiro/specs/preverix-pmv/tasks.md, en español, como lista de implementación ordenada por dependencias. Usa tareas T-01 en adelante, todas - [ ], con requisitos asociados y resultado de aceptación. No ejecutes ninguna tarea, no hagas commits, no cambies otros archivos. Cuando guardes tasks.md, detente.
```

Prompt enviado a Kiro para ampliar el diseño:

```text
Conserva el diseño completo que ya existe y genera una ampliación concreta en design.md: sección 7, «Contratos internos de orquestación y orden de migraciones». Define rutas internas PHP para crear ejecución, reservar texto, reservar llamada y registrar resultado; argumentos, autenticación de servicio y errores. Debe existir un único dueño de reserva por operación: n8n solicita a PHP la reserva de cada llamada inmediatamente antes de Gemini; los controladores no vuelven a reservar esa llamada. La fuente y cada texto se reservan al ingresar por PHP, no de nuevo por n8n. Toda reserva lleva ejecucion_id y clave_operacion idempotente. Define migraciones en dos fases para evitar FKs a tablas aún inexistentes: crear tablas y luego ALTER TABLE para relaciones cruzadas; sin FOREIGN_KEY_CHECKS=0. En MySQL, usa índice UNIQUE normal sobre columna generada serie_actual con NULL en históricos; no índices parciales con WHERE. Persona real requiere fuente_oficial_id no nulo, simulada requiere DEMO-. No implementes ni ejecutes tareas, no cambies requirements.md ni tasks.md, no hagas commits. Solo escribe esta ampliación de diseño y detente.
```

### D.3 Decisiones de aceptación y rechazo

Se conservó de Kiro: estructura de historias EARS, identificadores, listado de 30 tareas y propuesta de rutas internas. Se corrigieron las cinco deficiencias del bloque C. Se mantuvieron del D0 los límites y exclusiones; se descartaron explicaciones técnicas incorrectas y condiciones de aceptación que permitían datos reales sin respaldo. No se implementó ninguna función del PMV.

## E. Revisión documental y publicación

Revisión local realizada el 5 de diciembre de 2026: 240 comprobaciones documentales aprobadas y cero errores en la auditoría de estructura, referencias, criterios, JSON, D0 y patrones de claves en archivos/historial. Los cuatro diagramas se procesaron con Mermaid y se inspeccionaron sus renders; los C4 se ajustaron para mejorar legibilidad. Estas herramientas de revisión y sus imágenes temporales se conservan fuera del repositorio de entrega, que mantiene la estructura exigida.

| Comprobación del Día 2 | Evidencia |
|---|---|
| Estructura obligatoria | 13 archivos finales, con rutas exactas; el identificador individual sustituye N del nombre del repositorio. |
| Requisitos y cobertura | 21 historias con criterios EARS; dos o más por componente; ocho orígenes del D0. |
| Trazabilidad | Ocho filas en A y ocho en B; enlaces a requisitos y anclas de diseño existentes. |
| Diseño | C4 contexto/contenedores, ER con las nueve entidades mínimas y soportes, seis ejemplos JSON de IA y siete pantallas. |
| Decisiones | Dos ADR con contexto, decisión, alternativas descartadas y consecuencias. |
| Continuidad | 30 tareas sin marcar, dependencias explícitas y pruebas futuras PA-01 a PA-12. |
| Seguridad de publicación | .env ignorado; sin claves en los archivos y sin datos personales de investigación. |
| D0 | PDF original conservado y cotejado por hash. |

Las verificaciones documentales no equivalen a pruebas funcionales ni garantizan una calificación. No se ha ejecutado PHP/MySQL/MCP/n8n del producto; eso corresponde a tareas posteriores. Antes del cierre del curso se debe confirmar el acceso público del repositorio y publicar únicamente su enlace en Padlet. No se registra una publicación en Padlet que no se haya realizado.
