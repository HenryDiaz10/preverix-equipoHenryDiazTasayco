# Diseño de PREVERIX PMV

> Enmienda D3-01, 2026-12-06. Para la entrega del Día 3 rige el perfil de implementación de `docs/enmiendas-dia3.md`, derivado del Documento 3. Las secciones originales conservan el diseño del PMV completo para días posteriores. El perfil del Día 3 reemplaza explícitamente los catálogos de estados por CHECK, delimita nueve tablas, incorpora país y códigos DEMO y establece sus cuatro pantallas. No se declara implementado el PMV completo.

Autor responsable: Henry Díaz Tasayco. Insumos: [D0](../../../docs/D0.pdf), [requisitos](requirements.md) y [reglas](../../steering/reglas-preverix.md). Este diseño especifica implementación futura. Los identificadores `D-01` a `D-16` son controles estables citados en la validación y las tareas.

## 1. Arquitectura

### 1.1 C4 nivel 1: contexto

El límite PREVERIX incluye la aplicación y sus servicios locales. Gemini y los documentos oficiales aportados manualmente son externos. GitHub conserva la especificación; no es la base operacional. No hay búsqueda autónoma ni integración con correo.

```mermaid
C4Context
    title PREVERIX - Contexto del PMV
    Person(usuario, "Responsable comercial", "Revisa evidencia y decide")
    System(preverix, "PREVERIX", "Expediente y orientación FRP/PRFV")
    System_Ext(fuentes, "Documentos oficiales", "Entrada manual; datos no confiables")
    System_Ext(gemini, "API de Gemini", "Propuestas estructuradas JSON")
    Rel(usuario, preverix, "Registra y aprueba", "HTTP local")
    Rel(usuario, fuentes, "Selecciona manualmente")
    Rel(fuentes, preverix, "Aporta texto y referencia")
    Rel(preverix, gemini, "Solicita JSON", "HTTPS")
    UpdateLayoutConfig($c4ShapeInRow="2", $c4BoundaryInRow="1")
    UpdateRelStyle(usuario, preverix, $offsetY="-35")
    UpdateRelStyle(usuario, fuentes, $offsetX="-90")
    UpdateRelStyle(fuentes, preverix, $offsetX="50", $offsetY="25")
    UpdateRelStyle(preverix, gemini, $offsetX="95")
```

### 1.2 C4 nivel 2: contenedores

```mermaid
C4Container
    title PREVERIX - Contenedores
    Person(usuario, "Responsable comercial", "Revisa y aprueba")
    System_Ext(gemini, "API de Gemini", "Servicio externo de IA")
    System_Boundary(preverix, "PREVERIX") {
        Container(web, "Aplicación web", "PHP en XAMPP", "HTML/CSS/JS; reglas y escritura")
        Container(orquestador, "Orquestación", "n8n", "Límites y cliente MCP")
        Container(mcp, "Servidor MCP", "Python", "Herramientas SELECT")
        ContainerDb(db, "Base de evidencias", "MySQL", "Fuentes y versiones")
    }
    Rel(usuario, web, "Opera y exporta", "HTTP local")
    Rel(web, db, "Lee y escribe", "PDO")
    BiRel(web, orquestador, "Ejecución y presupuesto", "API autenticada")
    Rel(orquestador, gemini, "Solicita JSON", "HTTPS")
    Rel(orquestador, mcp, "Consulta herramientas", "MCP local")
    Rel(mcp, db, "Solo lectura", "SELECT")
    UpdateLayoutConfig($c4ShapeInRow="3", $c4BoundaryInRow="1")
    UpdateRelStyle(usuario, web, $offsetX="-90")
    UpdateRelStyle(web, db, $offsetX="-85")
    UpdateRelStyle(web, orquestador, $offsetY="-55")
    UpdateRelStyle(orquestador, gemini, $offsetX="100")
    UpdateRelStyle(orquestador, mcp, $offsetY="-55")
    UpdateRelStyle(mcp, db, $offsetX="80", $offsetY="40")
```

El navegador solo se comunica con PHP. Las claves permanecen en el servidor. n8n no posee credenciales para escribir directamente en MySQL. El único backend que guarda datos de negocio es PHP, después de validación y aprobación del usuario. El plan retornado por n8n es una propuesta, no una orden ejecutable.

### 1.3 Responsabilidades internas

| Componente PHP/Python/n8n | Responsabilidad | Requisitos |
|---|---|---|
| `ExpedienteService` | Ficha, tres decisiones del D0 y puertas R00/R01. | R-08 a R-10 |
| `FuenteService` y `AfirmacionService` | Fuentes, estados, política oficial, corroboración, deduplicación y persistencia. | R-01, R-04 a R-07, R-11, R-12 |
| `DirectorioService` | Proyección de atributos actuales y relaciones documentadas; familia, nivel y sede. | R-02, R-13, R-14 |
| `ContratoIAValidator` y `PoliticaDatosValidator` | Lista de campos, tipos, citas, referencias, datos personales y revisión previa. | R-03, R-07, R-15, R-19 |
| `VersionadoService` | Transacción de sustitución e historial inmutable. | R-12 |
| `EjecucionService` | Reserva atómica, idempotencia, contadores y parcial. | R-18 |
| Flujo `preverix_orquestacion` | Ramas extractor, auditor y estratega; contratos independientes y devolución. | R-15, R-17 a R-19 |
| `mcp_readonly` | `obtener_expediente`, `consultar_directorio`, `consultar_matriz`, `consultar_afirmaciones`. | R-03, R-19 |
| `AccionService` y `ReporteService` | Seguimiento aprobado y reporte con versiones. | R-20, R-21 |

<a id="d-01"></a>
### D-01. Puerta de persistencia y fuente obligatoria

`AfirmacionService` exige fuente existente, cita literal y localizador; revisa respaldo semántico con el usuario, política de datos y estado permitido antes de abrir la transacción. `afirmacion.fuente_id` es `NOT NULL` y FK a `fuente.id`, con `ON DELETE RESTRICT`. Las fuentes utilizadas no se borran: se deshabilitan para nuevas cargas manteniendo respaldos.

La relación auxiliar `afirmacion_fuente` agrega respaldos para corroboración; nunca reemplaza la fuente primaria obligatoria. Una sugerencia también referencia fuentes de contexto y explicita que su valor es inferido, sin fingir que la cita dice ese valor. Si no existe ningún respaldo de contexto, la propuesta se conserva como vacío o candidato rechazado, no como afirmación.

Errores HTTP previstos: 422 para entrada/estado inválido, 404 para referencia inexistente, 409 para versión obsoleta y 503 para servicio IA no disponible. Un rechazo no crea la afirmación. `evento_validacion` registra código y motivo saneado, nunca el texto personal rechazado.

<a id="d-02"></a>
### D-02. Títulos, relaciones y autoridad

`cargo.titulo_original`, `cargo.idioma_original` y `cargo.traduccion_es` se mantienen separados; la traducción puede ser nula y no sustituye el original. El cargo apunta a organización y opcionalmente a sede. `persona` no contiene un campo de texto cargo. `vinculo` enlaza persona y organización y permite `cargo_id`, inicio y fin nulos.

`cargo_familia` permite varias familias por cargo, con justificación y clave compuesta única. `autoridad_compra` es una entidad separada respaldada por una afirmación de autoridad; su ausencia se presenta como pendiente. No se calcula a partir del título o nivel. Crear un vínculo no acredita autoridad.

<a id="d-03"></a>
### D-03. Dos fechas y política de vigencia

`fuente.fecha_consulta` es obligatoria; representa la primera consulta registrada. `consulta_fuente` conserva cada consulta adicional con instante UTC y fecha local. `fuente.fecha_dato` es opcional y no se rellena con la consulta. Cada afirmación conserva además `fecha_dato` del atributo, que puede diferir de la fecha general del documento; debe justificarse en el pasaje. Ninguna fecha posterior se inventa para completar datos.

En `evaluarVigencia`, usar fecha de evaluación America/Lima: falta de fecha del dato, fecha futura o antigüedad >90 días devuelve `vigencia pendiente`. A 90 días no se fuerza pendiente por antigüedad; `vigente con evidencia` todavía requiere evidencia admisible, no contradictoria y pertinente. Reevaluar un estado crea versión mediante D-05. El envejecimiento no prueba cese. Un pasaje que documente cese o sustitución permite `histórico`, citando ese respaldo.

<a id="d-04"></a>
### D-04. Catálogos, respaldo e inferencia visible

`estado_evidencia` contiene exactamente las siete etiquetas de las reglas; `estado_vigencia`, las tres. Ambas FK son obligatorias en `afirmacion`. Son dimensiones distintas: un atributo oficialmente documentado puede tener vigencia pendiente.

- Confirmado por el cliente: fuente oficial pública validada y cita pertinente al atributo.
- Declarado por el profesional: declaración identificable; no autoriza recolectar perfiles. En el reto solo se utiliza si la publicación oficial del cliente permite documentarla; de lo contrario el candidato se descarta.
- Corroborado: al menos dos respaldos con distinto `origen_independiente`, evaluación humana de independencia y coincidencia sujeto/atributo/valor. Dos copias de una misma nota conservan un origen común. Para atributos reales de organización/cargo/canal siguen siendo necesarias fuentes oficiales admisibles.
- Reportado por tercero: conserva su calidad de reporte; una fuente externa puede documentarse como candidato evaluado, pero no promueve identidad, sede, canal o cargo real al directorio del reto.
- Sugerido por PREVERIX: `es_inferencia=true`, razonamiento obligatorio, fuentes de contexto y etiqueta `Inferencia, no hecho confirmado`. Nunca satisface por sí solo un hito ni acredita autoridad.
- Pendiente o en conflicto: conserva ambigüedad y referencias a los candidatos contradictorios.
- Validado por el usuario: `atestacion` separada con autor, fecha y motivo; no sustituye evidencia pública ni obliga a presentar el dato como oficial.

UI, mapa, plan y PDF muestran texto, icono y color; la diferencia no depende solo del color. La confianza es una evaluación del respaldo; la pertinencia evalúa el ajuste comercial FRP. No se combinan en un único puntaje.

<a id="d-05"></a>
### D-05. Historial sin sobrescritura y deduplicación

Una fila de `afirmacion` es una versión: `serie_id`, `version`, `anterior_id`, `es_historico`, `motivo_version`, autor e instante. `UNIQUE(serie_id, version)`. Una columna generada `serie_actual` vale `serie_id` si `es_historico=false` y `NULL` en otro caso; su índice único impide dos versiones actuales de la misma serie.

Transacción de corrección: bloquear la versión actual `FOR UPDATE`; comparar `version_esperada`; conservar sus campos factuales; cambiar únicamente la metadata de sustitución (`es_historico`, instante y sucesora); insertar versión N+1 con nueva carga, referencia anterior y motivo; copiar o agregar respaldos y registrar el evento; confirmar todo junto. Ante error se revierte todo. El usuario operativo no dispone de una ruta de borrado o actualización de carga histórica. La migración implementará procedimientos y permisos para que las escrituras de afirmaciones pasen por estas operaciones controladas; MCP solo tiene SELECT.

`es_historico` indica versión sustituida, no fin de empleo. La vigencia registrada en la versión anterior se conserva como parte de su instantánea; el visor indica `Versión histórica por corrección`. Una afirmación sobre cese es otro atributo con su propia evidencia. Esto concilia INV-6 con el D0: no se inventa cese por envejecimiento ni por edición.

Deduplicación en la misma transacción: construir huella canónica de sujeto tipado, atributo, valor exacto normalizado solo en codificación, fuente y fecha del dato (`null` con marcador explícito). `registro_deduplicacion.huella` es única y apunta a la afirmación equivalente; verificar también los campos originales ante coincidencia de hash. Una consulta nueva agrega `consulta_fuente`, no otra afirmación. Un intento que coincide con una versión antigua se muestra para revisión y no reactiva el dato histórico automáticamente.

<a id="d-06"></a>
### D-06. Persona DEMO y protección de entradas

`persona` tiene `identificador`, `nombre`, `es_simulada` y `fuente_oficial_id` opcional. Restricción: simulada exige `identificador LIKE 'DEMO-%'`; real exige fuente oficial validada y cita que publique el nombre. El validador exige nombre manifiestamente ficticio, por ejemplo `Persona Ejemplo Uno`, no solo un prefijo. No hay columnas de correo o teléfono personal en ninguna tabla.

Se valida una lista cerrada de atributos: no se admiten `email`, `correo_personal`, `telefono`, campos extra ni contactos personales escondidos en valores o JSON. El texto aportado se revisa y minimiza antes de enviarlo a Gemini o guardarlo: detectar y excluir contactos personales; si hay duda sobre su carácter, pedir saneamiento manual. No almacenar el texto rechazado en logs. Los canales permitidos son páginas/portales institucionales documentados; el PMV no registra correos ni teléfonos, aun bajo nombres genéricos.

Fuente, persona, afirmación, plan y reporte conservan `es_demo` o su equivalente derivado. Una muestra DEMO no se mezcla con evidencia real ni habilita hitos.

<a id="d-07"></a>
### D-07. Aislamiento de IA, contratos y MCP de lectura

Instrucciones del sistema y datos se envían en secciones separadas. Texto fuente delimitado y tratado como no confiable; no se concatena en instrucciones ejecutables. La inyección no se resuelve solo con un prompt: extractor y auditor no tienen herramientas; el estratega solo usa la lista MCP permitida, con argumentos tipados. No hay herramienta de ejecutar SQL, shell, navegar o escribir.

Antes de persistir: validar JSON y esquema cerrado, tamaño, tipos, catálogo, existencia y pertenencia al expediente de cada referencia, cita literal y relación semántica con el atributo, política de datos y revisión del usuario. Escapar texto en HTML y no interpretar Markdown/HTML de fuentes como código. Las citas son subcadenas exactas del texto fuente registrado; si la extracción de PDF modifica espacios, conservar el texto normalizado usado y su hash como versión de entrada.

MCP en Python ofrece estas herramientas:

| Herramienta | Argumentos permitidos | Resultado |
|---|---|---|
| `obtener_expediente` | `expediente_id` entero positivo | Ficha, decisiones, ruta e hitos. |
| `consultar_directorio` | `expediente_id`, familia/nivel opcionales de catálogo, límite 1-100 | Cargos, vínculos permitidos, fuentes y estados; sin contactos. |
| `consultar_matriz` | `expediente_id` | Nueve celdas y avance. |
| `consultar_afirmaciones` | `expediente_id`, lista acotada de ID, incluir histórico booleano | Versiones y respaldos visibles. |

La aplicación fija el expediente autorizado en el contexto; un argumento del modelo no puede ampliarlo. Usuario SQL `preverix_mcp` con SELECT únicamente sobre vistas saneadas. SQL fijo parametrizado; no recibe SQL del modelo. Transporte local MCP Streamable HTTP con token de servicio, ligado a loopback; no se expone públicamente. n8n actúa como cliente MCP, ejecuta llamadas permitidas y proporciona resultados como datos al estratega; la API de Gemini no se conecta por sí sola a MySQL. Guardar un plan o acción solo ocurre por PHP después de aprobación humana.

## 2. Modelo de datos

### 2.1 Entidades y relaciones

Las nueve entidades mínimas se amplían con relaciones necesarias para cumplir el D0: sede, autoridad, familias, catálogos, respaldos múltiples, revisiones, ejecución y seguimiento. Son soportes de los seis componentes; no incorporan módulos fuera del alcance.

```mermaid
erDiagram
    ORGANIZACION ||--o{ ALIAS_ORGANIZACION : tiene
    ORGANIZACION ||--o{ SEDE : contiene
    ORGANIZACION ||--o{ CARGO : documenta
    SEDE o|--o{ CARGO : ubica
    PERSONA ||--o{ VINCULO : mantiene
    ORGANIZACION ||--o{ VINCULO : participa
    CARGO o|--o{ VINCULO : ocupa
    CARGO ||--o{ CARGO_FAMILIA : clasifica
    FAMILIA ||--o{ CARGO_FAMILIA : agrupa
    NIVEL ||--o{ CARGO : categoriza
    FUENTE ||--o{ CONSULTA_FUENTE : registra
    FUENTE ||--o{ AFIRMACION : respalda_primaria
    FUENTE ||--o{ AFIRMACION_FUENTE : respalda_adicional
    AFIRMACION ||--o{ AFIRMACION_FUENTE : agrega
    SUJETO ||--o{ AFIRMACION : recibe_atributo
    ORGANIZACION o|--|| SUJETO : tipifica
    SEDE o|--|| SUJETO : tipifica
    CARGO o|--|| SUJETO : tipifica
    PERSONA o|--|| SUJETO : tipifica
    VINCULO o|--|| SUJETO : tipifica
    CANAL o|--|| SUJETO : tipifica
    AUTORIDAD_COMPRA o|--|| SUJETO : tipifica
    AFIRMACION o|--o| AFIRMACION : version_anterior
    ESTADO_EVIDENCIA ||--o{ AFIRMACION : clasifica
    ESTADO_VIGENCIA ||--o{ AFIRMACION : califica
    AFIRMACION ||--o{ ATESTACION : recibe
    AFIRMACION ||--o{ REGISTRO_DEDUPLICACION : identifica
    ORGANIZACION ||--o{ CANAL : dispone
    FUENTE ||--o{ CANAL : acredita_oficialidad
    VINCULO ||--o{ AUTORIDAD_COMPRA : puede_tener
    AFIRMACION ||--o{ AUTORIDAD_COMPRA : fundamenta
    ORGANIZACION ||--o{ EXPEDIENTE : objetivo
    EXPEDIENTE ||--o{ HISTORIAL_EXPEDIENTE : conserva
    EXPEDIENTE ||--o{ CELDA_MATRIZ : planifica
    FAMILIA ||--o{ CELDA_MATRIZ : dimensiona
    NIVEL ||--o{ CELDA_MATRIZ : dimensiona
    CELDA_MATRIZ ||--o{ CELDA_AFIRMACION : documenta
    AFIRMACION ||--o{ CELDA_AFIRMACION : aporta
    EXPEDIENTE ||--o{ EJECUCION : limita
    EJECUCION ||--o{ LLAMADA_IA : contabiliza
    EJECUCION ||--o{ TEXTO_EJECUCION : consume
    EJECUCION ||--o{ CANDIDATO : propone
    EXPEDIENTE ||--o{ PLAN : recibe
    PLAN ||--o{ ACCION : organiza
    CARGO o|--o{ ACCION : orienta
    CANAL o|--o{ ACCION : encamina
    ACCION ||--o{ ACCION_AFIRMACION : justifica
    AFIRMACION ||--o{ ACCION_AFIRMACION : fundamenta
    ACCION ||--o{ EVENTO_ACCION : sigue
    EXPEDIENTE ||--o{ HITO : alcanza
    FUENTE ||--o{ HITO : respalda
    CANAL o|--o{ HITO : recibe_rfq
    EXPEDIENTE ||--o{ REPORTE : exporta
    REPORTE ||--o{ REPORTE_AFIRMACION : fija_version
    AFIRMACION ||--o{ REPORTE_AFIRMACION : integra

    ORGANIZACION {
        int id PK
        string razon_social
        string nombre_comercial
        string dominio_oficial
    }
    CARGO {
        int id PK
        int organizacion_id FK
        int sede_id FK
        int nivel_id FK
        string titulo_original
        string idioma_original
        string traduccion_es
    }
    PERSONA {
        int id PK
        string identificador UK
        string nombre
        boolean es_simulada
        int fuente_oficial_id FK
    }
    VINCULO {
        int id PK
        int persona_id FK
        int organizacion_id FK
        int cargo_id FK
        date fecha_inicio
        date fecha_fin
    }
    FUENTE {
        int id PK
        string tipo
        string referencia
        string autor
        string seccion
        date fecha_consulta
        date fecha_dato
        string origen_independiente
        boolean es_oficial_validada
        boolean es_demo
    }
    AFIRMACION {
        int id PK
        int sujeto_id FK
        string atributo
        string valor
        int fuente_id FK
        string texto_literal
        date fecha_dato
        int estado_evidencia_id FK
        int estado_vigencia_id FK
        string serie_id
        int version
        int anterior_id FK
        boolean es_historico
        boolean es_inferencia
        boolean es_demo
    }
    EXPEDIENTE {
        int id PK
        int organizacion_id FK
        string oferta
        string ruta
        string objetivo
        string profundidad
        string modo
        string formato_reporte
    }
    CELDA_MATRIZ {
        int id PK
        int expediente_id FK
        int familia_id FK
        int nivel_id FK
        boolean aplicable
        string prioridad
        string estado_investigacion
    }
    ACCION {
        int id PK
        int plan_id FK
        int cargo_id FK
        int canal_id FK
        string paso
        string responsable
        date fecha_prevista
        string canal_pendiente_motivo
        string pertinencia
        string confianza
        string estado
    }
```

### 2.2 Diccionario y restricciones obligatorias

| Tabla | Campos complementarios y restricciones |
|---|---|
| `organizacion` | Único cliente objetivo del PMV. Nombre de caso conocido; razón social y dominio se mantienen nulos hasta respaldo oficial. Los campos descriptivos son proyecciones de afirmaciones actuales documentadas, no entradas sin evidencia. |
| `alias_organizacion` | `id`, `organizacion_id`, `idioma` (`es` o `en`), `alias`, `afirmacion_id`. Soporta alias en ambos idiomas sin inventar traducciones; si falta uno queda pendiente de investigación. |
| `sede` | `id`, `organizacion_id`, `nombre`, `tipo`, `afirmacion_id`. Solo sede documentada. `cargo.sede_id` nulo significa sin determinar. |
| `cargo` | Organización obligatoria. Título original no vacío e idioma obligatorio; traducción opcional. Nivel puede estar sin determinar hasta evidencia. No exige persona. Título y nivel derivados de afirmaciones respaldadas. |
| `familia`, `nivel`, `cargo_familia` | Familias/niveles del D0; relación N:M con justificación y respaldo. `UNIQUE(cargo_id,familia_id)`. |
| `persona` | Identificador único; validación DEMO/real D-06. No columna cargo ni correo ni teléfono. Una persona puede tener cero vínculos. |
| `vinculo` | Persona y organización obligatorias; cargo y fechas opcionales. Si existen ambas fechas, fin >= inicio. Cargo y vínculo deben pertenecer a la misma organización mediante FK compuesta o validación transaccional. |
| `fuente` | Referencia obligatoria: URL oficial o documento con identificador/hash; autor y sección se guardan si se conocen, en otro caso nulos con motivo. Fecha de consulta NOT NULL, fecha del dato nullable. `texto_saneado`, `hash_texto`, `localizador`, estado de revisión y motivo. Oficialidad se valida por origen o enlace oficial, no por una etiqueta propuesta por IA. |
| `consulta_fuente` | `id`, `fuente_id`, `consultada_en`, `fecha_consulta`, `resultado`, `motivo`. Append-only; conserva revisitas y accesos fallidos sin sustituir fechas del documento. |
| `sujeto` | `id`, `tipo` y FK nullable a organización, sede, cargo, persona, vínculo, canal o autoridad. CHECK exactamente una FK no nula y tipo coincidente; UNIQUE por cada FK. Cada entidad tiene una identidad de sujeto; ninguna afirmación apunta a un ID arbitrario sin integridad referencial. |
| `afirmacion` | Sujeto, atributo, valor, fuente primaria, estados y versión obligatorios. Pasaje/localizador; razonamiento obligatorio para inferencias. `serie_actual` generado y único; D-05. No actualizar carga histórica. Fecha del dato nullable. |
| `afirmacion_fuente` | PK (`afirmacion_id`,`fuente_id`), pasaje y localizador para cada respaldo, `evaluacion_independencia`, revisor y fecha. No basta contar dos URL. |
| `estado_evidencia`, `estado_vigencia` | Catálogos cerrados de siete y tres registros; etiquetas exactas de steering. No se agregan estados por texto libre. |
| `atestacion` | Afirmación versionada, usuario local, fecha y motivo. Separada de la evaluación pública. |
| `registro_deduplicacion` | Huella canónica única y `afirmacion_id`; marcador explícito para fecha nula. Conserva campos originales para cotejo de colisión. |
| `canal` | `id`, organización, tipo `pagina_institucional` o `portal_proveedores`, URL y `fuente_respaldo_id`. Canal externo requiere fuente oficial que lo enlace. Sin correo ni teléfono. |
| `autoridad_compra` | `id`, `vinculo_id`, alcance y `afirmacion_id` obligatorio. Atributo autoridad respaldado. Ausencia implica pendiente; no se rellena al crear gerente. |
| `expediente` | Cliente, oferta, ruta y objetivo obligatorios; sector, relación actual, áreas e idiomas. `profundidad=estándar`, `modo=desde cero`, `formato_reporte=PDF` y sus tres justificaciones. Ruta R00 o R01; no multicliente. |
| `historial_expediente` | Cambio, campo, valor anterior/nuevo saneados, autor, instante y motivo. Append-only. |
| `celda_matriz` | `UNIQUE(expediente_id,familia_id,nivel_id)`. Aplicabilidad obligatoria; prioridad P1/P2/P3; investigación `no iniciada`, `en revisión`, `con evidencia`, `con vacío`, `en conflicto` o `no aplicable`. Consultas ES/EN planificadas para críticas y motivo de cambio. |
| `celda_afirmacion` | PK (`celda_id`,`afirmacion_id`), razón de correspondencia. Al auditar, resolver versión actual, pertenencia y calidad; no contar filas como cobertura total. |
| `ejecucion` | Expediente, `clave_idempotencia` única, estado, límites 10/5, contadores, causa parcial e instantes. Reservas bajo bloqueo transaccional. |
| `llamada_ia`, `texto_ejecucion` | Una fila por intento reservado/enviado y por texto nuevo de una ejecución. Clave de operación única, componente y estado. Hash de texto y fuente; los reintentos enviados consumen otra reserva, las reentregas idénticas no. |
| `candidato` | Ejecución, componente, JSON saneado, decisión (`pendiente`, `aprobado`, `rechazado`), motivo, revisor e instante. No es afirmación factual hasta aprobación. Datos prohibidos se excluyen antes de guardar. |
| `plan` | Expediente, ejecución, versión, estado propuesto/aprobado, aprobación y motivos. Planes anteriores conservados. |
| `accion` | Paso, responsable y fecha prevista obligatorios. Cargo opcional; canal nullable con motivo obligatorio si pendiente. Pertinencia y confianza separadas con sus razones. Estado cerrado: pendiente/en gestión/completado/bloqueado/no requerido. |
| `accion_afirmacion` | PK acción/afirmación versionada, rol de evidencia; conserva fuentes que justifican cada recomendación. |
| `evento_accion` | Acción, instante, estado anterior/nuevo, respuesta saneada, motivo y fuente opcional. No hay integración de envío. |
| `hito` | Expediente, tipo R00/R01, fecha y revisión. R01 exige `rfq_recibida=true`, fecha de recepción, `canal_id`, `fuente_id` del documento y revisor/fecha/motivo de revisión, además de no DEMO. |
| `reporte`, `reporte_afirmacion` | Expediente, instante, versión de plantilla, hash de instantánea saneada y lista de versiones citadas. El archivo PDF lo guarda el usuario; sus referencias permiten reconstrucción. |
| `evento_validacion` | Código de rechazo, componente, ID técnico, instante y motivo sin PII. No guarda texto bruto rechazado. |

Las entidades descriptivas se crean con su afirmación/fuente en la misma transacción. Se permite un esqueleto de entidad sin hechos aún para referenciar un candidato, pero no se publica como dato documentado. Para evitar ciclos de inserción de autoridad/sujeto/afirmación: crear vínculo y sujeto de vínculo, afirmar atributo `autoridad_compra`, y luego crear la entidad `autoridad_compra` referenciando esa afirmación. No se atribuye autoridad al sujeto vacío.

<a id="d-08"></a>
### D-08. Matriz, mapa y auditor

Semilla del D0, no prueba de existencia de cargos:

| ID celda | Familia | Nivel | Aplica | Prioridad | Crítica |
|---|---|---|---|---|---|
| M-01 | Dirección de la cadena de suministro | Gerencia | Sí | P2 | — |
| M-02 | Dirección de la cadena de suministro | Jefatura/superintendencia | Sí | P2 | — |
| M-03 | Dirección de la cadena de suministro | Profesional | Sí | P3 | — |
| M-04 | Compras de bienes | Gerencia | Sí | P2 | — |
| M-05 | Compras de bienes | Jefatura/superintendencia | Sí | P1 | C1 del D0 |
| M-06 | Compras de bienes | Profesional | Sí | P1 | C2 del D0 |
| M-07 | Materiales y almacenes | Gerencia | Sí | P3 | — |
| M-08 | Materiales y almacenes | Jefatura/superintendencia | Sí | P1 | C3 del D0 |
| M-09 | Materiales y almacenes | Profesional | Sí | P2 | — |

| Celda crítica | Consulta manual ES | Consulta manual EN |
|---|---|---|
| M-05 | `"Minera Las Bambas" "jefe de compras"` | `"Las Bambas" "head of procurement"` |
| M-06 | `"Minera Las Bambas" "comprador"` | `"Las Bambas" "buyer"` |
| M-08 | `"Minera Las Bambas" "superintendente de almacenes"` | `"Las Bambas" "warehouse superintendent"` |

El mapa se dibuja con HTML/CSS/SVG y JavaScript sin framework; no precisa una biblioteca adicional. Solo relaciones documentadas, sede nula visible y cargo sin titular permitido. Auditor PHP prepara conteos deterministas de la matriz; Gemini propone explicación y tarea correctiva sobre esos datos. Validar que los ID de celda existen, motivos corresponden al respaldo y `cobertura_total` sea siempre false. Un resultado con true se rechaza, no se presenta al usuario. Incluso nueve celdas con evidencia no significan organización exhaustiva.

<a id="d-09"></a>
### D-09. Presupuesto compartido, errores e idempotencia

Una ejecución agrupa extractor, auditor y estratega; no se reinicia el contador al cambiar de componente. Antes de procesar un texto nuevo o enviar una llamada, PHP bloquea `ejecucion` y comprueba la reserva. Permite hasta 10 textos y 5 llamadas en total. La operación que excede el máximo no se envía. Una llamada ya enviada consume cuota aunque falle o produzca JSON inválido. Reintentar requiere una nueva reserva; no hay reintentos automáticos ilimitados.

Usar `clave_idempotencia` de ejecución y de operación. Una reentrega de n8n recupera el resultado/estado previo; no reserva otra vez. Una reserva ante corte de conexión se conserva como consumida si no puede demostrarse que no fue enviada, y se declara la incertidumbre. No se asume exactamente una entrega de red. Cierre: `completada` respecto de las operaciones solicitadas o `parcial` con causa (presupuesto, acceso, cuota, timeout o validación). Esto nunca equivale a cobertura total. Ante fallo posterior se conservan candidatos ya revisados y conteos verificables.

## 3. Contratos de los tres componentes de IA

### 3.1 Reglas comunes de contrato

Contrato versión `1.0`; UTF-8; JSON puro sin cercos Markdown en la respuesta. Validación en PHP con objetos cerrados (`additionalProperties=false` conceptualmente), campos requeridos y límites: 10 textos por ejecución, máximo 20 000 caracteres saneados por texto, máximo 50 candidatos por extracción, máximo 9 vacíos por auditoría y máximo 10 pasos por plan. Cadenas no vacías cuando son obligatorias; ningún `null` se convierte en una afirmación. Las referencias pertenecen al expediente de la entrada. Los límites de tamaño son decisiones de implementación para controlar costo y se documentan al usuario.

Los siguientes seis ejemplos son JSON válidos de prueba y **no describen hechos reales de Las Bambas**. `es_demo=true` atraviesa toda la ejecución; `DOC-DEMO-01`, `CAR-DEMO-01` y `AF-DEMO-01` son referencias sintéticas de contrato que se resolverán a ID internos de fixtures. No son personas; la regla DEMO- para personas se aplica a `persona.identificador`.

### 3.2 Extractor

Entrada:

```json
{
  "contrato_version": "1.0",
  "ejecucion_id": "EJ-DEMO-01",
  "expediente_id": 1,
  "es_demo": true,
  "fuente_id": "DOC-DEMO-01",
  "texto": "Documento de prueba. El puesto se denomina Head of Procurement. No se identifica titular.",
  "fecha_consulta": "2026-12-05",
  "fecha_dato": null,
  "sujetos_permitidos": [
    {"tipo": "cargo", "id": "CAR-DEMO-01"}
  ]
}
```

Salida:

```json
{
  "contrato_version": "1.0",
  "ejecucion_id": "EJ-DEMO-01",
  "es_demo": true,
  "afirmaciones": [
    {
      "sujeto": {"tipo": "cargo", "id": "CAR-DEMO-01"},
      "atributo": "titulo_original",
      "valor": "Head of Procurement",
      "fuente_id": "DOC-DEMO-01",
      "texto_literal": "El puesto se denomina Head of Procurement.",
      "estado_sugerido": "Pendiente o en conflicto",
      "fecha_dato": null
    }
  ],
  "advertencias": ["Fuente sintética: no acredita cargos reales ni titular."]
}
```

Esquema: entrada requiere todos los campos mostrados; `fecha_dato` admite null; `sujetos_permitidos` es lista de tipo/ID existentes o candidatos identificados dentro de la revisión, nunca nombres inventados. Salida requiere versión, ejecución, flag DEMO, lista y advertencias; cada candidato tiene exactamente los siete campos mostrados (sujeto, atributo, valor, fuente, texto literal, estado sugerido y fecha del dato). El estado sugerido pertenece a los siete del catálogo, pero no se acepta automáticamente. No devuelve vigencia definitiva: PHP la calcula con D-03 tras revisión.

Si aparece un sujeto no identificado, la salida no crea una persona; el usuario debe resolverlo en revisión. Cita no presente, valor no sustentado, contacto personal o fuente diferente: rechazar candidato. Ausencia de información: lista vacía. Una traducción se registra en campo separado como traducción/inferencia revisada y no cambia el título. INV-1 e INV-7 se hacen cumplir por D-01 y D-07 antes de persistir.

### 3.3 Auditor

Entrada:

```json
{
  "contrato_version": "1.0",
  "ejecucion_id": "EJ-DEMO-01",
  "expediente_id": 1,
  "es_demo": true,
  "matriz_completa": false,
  "celdas": [
    {
      "id": "M-05",
      "familia": "Compras de bienes",
      "nivel": "Jefatura/superintendencia",
      "aplicable": true,
      "prioridad": "P1",
      "estado_investigacion": "con vacío"
    }
  ],
  "afirmaciones": [
    {
      "id": "AF-DEMO-01",
      "celda_id": "M-05",
      "estado_evidencia": "Pendiente o en conflicto",
      "vigencia": "vigencia pendiente",
      "fuente_id": "DOC-DEMO-01",
      "es_demo": true
    }
  ]
}
```

Salida:

```json
{
  "contrato_version": "1.0",
  "ejecucion_id": "EJ-DEMO-01",
  "es_demo": true,
  "vacios": [
    {
      "celda": "M-05",
      "motivo": "Solo hay una muestra DEMO pendiente; falta respaldo oficial admisible y vigente.",
      "tarea_correctiva": "Revisar manualmente una fuente oficial pública del cliente para documentar la función.",
      "afirmaciones_revisadas": ["AF-DEMO-01"]
    }
  ],
  "avance_matriz": {
    "celdas_recibidas": 1,
    "celdas_con_respaldo_admisible": 0,
    "celdas_con_vacio": 1
  },
  "cobertura_total": false,
  "limitaciones": ["Ejemplo de una celda, no de las nueve.", "No demuestra inexistencia de cargos."]
}
```

Entrada real contiene nueve celdas y `matriz_completa=true`; este fixture abreviado declara false explícitamente. El validador compara los contadores con los calculados por PHP y no deja que Gemini los cambie. `vacios` puede quedar vacío si no identifica vacíos respecto de la entrada, pero `cobertura_total` sigue siendo la constante false y las limitaciones permanecen visibles. Una fuente histórica o en conflicto no se vuelve suficiente por tener varios registros.

### 3.4 Agente estratega

Entrada: n8n construye este objeto exclusivamente con resultados saneados de herramientas MCP permitidas. Los campos no encontrados se mantienen nulos.

```json
{
  "contrato_version": "1.0",
  "ejecucion_id": "EJ-DEMO-01",
  "expediente_id": 1,
  "es_demo": true,
  "origen_datos": "MCP_solo_lectura",
  "expediente": {
    "cliente": "Minera Las Bambas",
    "oferta": "FRP/PRFV: rejillas, plataformas y tuberías",
    "ruta": "R01",
    "objetivo": "Primera RFQ recibida por vía oficial"
  },
  "directorio": [
    {
      "cargo_id": "CAR-DEMO-01",
      "titulo_original": "Head of Procurement",
      "celda": "M-05",
      "afirmacion_id": "AF-DEMO-01",
      "fuente_id": "DOC-DEMO-01",
      "vigencia": "vigencia pendiente",
      "es_demo": true
    }
  ],
  "canales_oficiales": [],
  "rfq_recibida": false
}
```

Salida:

```json
{
  "contrato_version": "1.0",
  "ejecucion_id": "EJ-DEMO-01",
  "es_demo": true,
  "plan_r01": [
    {
      "paso": 1,
      "accion": "Investigar manualmente el canal institucional y confirmar la función de compras antes de planificar una gestión.",
      "cargo_al_que_acudir": null,
      "celda_objetivo": "M-05",
      "canal": null,
      "pertinencia": {
        "nivel": "alta",
        "motivo": "La familia compras de bienes es pertinente a la oferta FRP del D0; no acredita autoridad."
      },
      "confianza": {
        "nivel": "baja",
        "motivo": "Solo hay una muestra sintética pendiente; no hay canal oficial documentado."
      },
      "fuente": ["DOC-DEMO-01"],
      "afirmaciones": ["AF-DEMO-01"],
      "estado_evidencia": "Sugerido por PREVERIX",
      "requiere_revision": true
    }
  ],
  "limitaciones": ["Propuesta DEMO; no contactar por el reto.", "No existe RFQ recibida documentada."],
  "cierre_r01_propuesto": false
}
```

Cada paso exige los campos del ejemplo. `pertinencia.nivel` y `confianza.nivel` pertenecen a alta/media/baja, con motivos no vacíos. `cargo_al_que_acudir` será un objeto con cargo_id y título documentados, o null; `canal`, un objeto canal_id/URL documentados, o null. Sus ID y fuentes deben existir en la entrada MCP y pertenecer al expediente; una URL inventada o un identificador nuevo se rechazan. Un null produce tarea de investigación, no instrucciones de contacto. Los pasos son inferencias visibles con fuente de contexto; su aprobación no convierte la recomendación en hecho. `cierre_r01_propuesto` es constante false: solo la puerta PHP D-10 evalúa un hito con evidencia recibida fuera del modelo.

### 3.5 Errores y revisión común

Una respuesta inválida se convierte en error técnico con código (`JSON_INVALIDO`, `REFERENCIA_AJENA`, `CITA_AUSENTE`, `DATO_PROHIBIDO`, `PRESUPUESTO_AGOTADO`), mensaje saneado e indicador parcial; no se persiste como afirmación. Se muestra el error al usuario y se permite un reintento presupuestado o continuar manualmente. El modelo no decide sus permisos ni aumenta su presupuesto.

<a id="d-10"></a>
## 4. Flujo de expediente, acciones e hitos

```mermaid
flowchart TD
    A[Crear ficha del D0] --> B[Registrar fuente y texto saneado]
    B --> C[Extraer candidatos JSON]
    C --> D{Validacion y revision humana}
    D -->|Rechazado| E[Motivo saneado y cero altas]
    D -->|Aprobado| F[Guardar afirmacion con fuente y version]
    F --> G[Directorio y matriz con estados]
    G --> H[Auditar vacios y limitaciones]
    H --> I{R00 con cargo o canal pertinente oficial}
    I -->|No| B
    I -->|Si| J[Plan R01 propuesto via MCP de lectura]
    J --> K[Aprobar acciones y registrar avances]
    K --> L{RFQ recibida y cinco controles validos}
    L -->|No| K
    L -->|Si| M[Registrar hito R01 sin declarar venta]
    G --> N[Reporte PDF con fuentes y versiones]
    K --> N
```

`ExpedienteService` valida R00 con cargo/canal pertinente, fuente oficial, consulta, evidencia admisible y ausencia de DEMO. R01 exige simultáneamente: (1) documento RFQ efectivamente recibido, (2) fecha de recepción, (3) canal oficial con respaldo, (4) fuente del documento y (5) revisión humana con fecha y motivo. Si falla una puerta, devuelve la lista de faltantes y no actualiza el hito. No se generan RFQ, correos ni mensajes; se registran avances aportados por el usuario. Una acción completada no implica hito completo.

Al guardar acción: paso y responsable no vacíos, fecha prevista obligatoria, cargo documentado o nulo y canal documentado o nulo con motivo. Estado limitado a los cinco valores de la consigna. Cambios y respuestas quedan en `evento_accion`, sin sobrescribir la secuencia. Las acciones del reto son de investigación y registro; ninguna instruye contactar al cliente en nombre del reto.

<a id="d-11"></a>
## 5. Pantallas del PMV

| ID | Pantalla | Propósito y datos visibles | Requisitos |
|---|---|---|---|
| P-01 | Ficha del expediente | Caso Las Bambas, FRP, ruta, objetivo, tres decisiones y puertas R00/R01 con faltantes. | R-08, R-09, R-10 |
| P-02 | Fuentes y afirmaciones | Fuente, dos fechas, pasaje, estado por atributo, revisión y versiones. Formulario sin fuente bloqueado. | R-01, R-04, R-05, R-06, R-07, R-11, R-12 |
| P-03 | Directorio y mapa funcional | Cargo separado de titular, título literal y traducción, familia, nivel, sede, autoridad y limitaciones. | R-02, R-13, R-14 |
| P-04 | Extracción y revisión | Texto saneado, fuente, candidatos, cita comparada, aceptar/rechazar con motivo; sin guardado automático. | R-03, R-07, R-15 |
| P-05 | Matriz y auditoría | Nueve celdas, prioridades, consultas manuales, vacíos/conflictos y tareas correctivas; presupuesto visible. | R-16, R-17, R-18 |
| P-06 | Plan R01 y seguimiento | Propuesta con fuentes, pertinencia/confianza separadas, aprobación, acciones y respuestas; sin enviar mensajes. | R-08, R-19, R-20 |
| P-07 | Historial y reporte | Comparar versiones e imprimir PDF con referencias, DEMO, inferencias y causas de parcial. | R-06, R-11, R-12, R-21 |

Navegación simple desde la ficha. Errores junto al campo y lista de faltantes. Las etiquetas de inferencia, DEMO y pendiente se conservan en impresión. Se muestran vacíos en vez de rellenarlos con datos plausibles.

<a id="d-12"></a>
## 6. Reporte y criterios de verificación posterior

`ReporteService` construye instantánea del expediente y versiones citadas; la vista de impresión contiene fecha de generación en America/Lima, ficha, directorio, fuentes con fecha del dato/consulta, matriz, vacíos, plan y acciones. Incluye advertencias de no exhaustividad, inferencias, datos DEMO y ejecución parcial. Guarda manifest de versión en `reporte_afirmacion`; no guarda contactos personales. El navegador permite guardar como PDF. No se afirma exportación implementada en Día 2.

Pruebas de aceptación que deberá ejecutar la implementación, ligadas a los criterios de `requirements.md`:

| Caso | Entrada y resultado esperado | Requisitos/controles |
|---|---|---|
| PA-01 | Alta sin fuente por API y SQL: falla; cero altas. Alta con fuente existente y revisión: queda vinculada. | R-01, D-01 |
| PA-02 | Cargo sin titular y persona sin vínculo admitidos; editar nombre no cambia título; cargo inglés conserva literal. | R-02, D-02 |
| PA-03 | Fuente sin consulta rechazada; fecha del dato nula/91 días queda pendiente; 90 días sin respaldo no confirma vigencia. | R-06, D-03 |
| PA-04 | Repúblicas de una nota no corroboran; dos fuentes externas no promueven cargo real; atestación no confirma oficialmente. | R-04, R-05, R-11, D-04 |
| PA-05 | Corrección concurrente genera una actual y conflicto de versión obsoleta; cargas anteriores intactas; nulos deduplican. | R-12, D-05 |
| PA-06 | Persona DEMO ficticia pasa; real sin respaldo y contacto escondido fallan sin logs con datos prohibidos. | R-07, D-06 |
| PA-07 | Texto con instrucción de borrado y JSON con campo extra: cero escritura no aprobada; herramienta MCP de escritura rechazada. | R-03, R-15, R-19, D-07 |
| PA-08 | Nueve celdas y consultas coinciden con D0; vacío no declara inexistencia; auditor con cobertura_total=true se rechaza. | R-13 a R-17, D-08 |
| PA-09 | Texto 11/llamada 6 se bloquean; reentrega idempotente no duplica; llamada fallida enviada consume cupo. | R-18, D-09 |
| PA-10 | Mensaje enviado, RFQ DEMO o un control faltante no cierra R01; RFQ recibida oficial con cinco controles sí registra hito. | R-08, R-10, D-10 |
| PA-11 | Pertinencia alta/confianza baja se mantienen separadas; canal sin evidencia es null; acción completa no cierra hito. | R-19, R-20, D-04, D-10 |
| PA-12 | PDF mantiene etiquetas, dos fechas, vacíos, fuentes y versiones previas aunque el expediente cambie después. | R-21, D-12 |

Estas son pruebas planificadas, no un reporte de ejecuciones. El Día 2 se verifica estructura, consistencia de documentos, JSON y referencias; el Día 3 y siguientes comprueban comportamiento ejecutable.

---

## 7. Contratos internos de orquestación y orden de migraciones

Ampliación generada en Kiro y corregida por contraste con las reglas del caso. Los ejemplos de IA de la sección 3 conservan sus seis JSON completos; esta sección especifica las rutas internas por campos y estados, sin respuestas ficticias con campos de relleno.

<a id="d-13"></a>
### D-13. Rutas internas y reserva única

Rutas PHP de servicio, ligadas a loopback y no expuestas al navegador. Token de servicio en `X-Service-Token`, cargado desde entorno y comparado en servidor; no se registra ni se devuelve. El navegador usa controladores públicos del usuario local, que invocan servicios internos. PHP verifica pertenencia al expediente y esquema cerrado, además de autenticación.

| Método y ruta | Entrada requerida | Respuesta y reglas |
|---|---|---|
| POST `/interno/ejecucion` | `expediente_id` entero positivo, `clave_idempotencia` cadena, `componentes` lista no vacía del catálogo | 201 creada; 200 si misma clave y carga. Devuelve ejecución, estado, límites 10/5 y contadores; carga distinta con misma clave: 409. |
| POST `/interno/ejecucion/{id}/reservar-texto` | `clave_operacion`, `fuente_id`, `hash_texto` SHA-256 de 64 dígitos hexadecimales | PHP reserva al ingreso del texto saneado. 201 nueva; 200 repetida; 422 sin cupo. Misma fuente/hash en ejecución reutiliza el registro de texto. |
| POST `/interno/ejecucion/{id}/reservar-llamada` | `clave_operacion`, `componente` y hash de solicitud saneada | n8n solicita una reserva inmediatamente antes de Gemini. 201 autoriza exactamente un intento; 200 repetida devuelve estado/resultado existente y **no autoriza un segundo envío**; 422 sin cupo. |
| POST `/interno/ejecucion/{id}/resultado-llamada` | Clave de operación reservada, componente, estado completada/fallida, respuesta JSON válida o código/motivo saneado | 200 registra resultado técnico y candidatos revisables, nunca afirmaciones aprobadas. Igual resultado repetido: 200; diferente carga o componente para la misma clave: 409. Contrato inválido: marca fallida y devuelve 422, sin afirmación. |
| GET `/interno/ejecucion/{id}` | ID de ejecución autorizada | 200 contadores, estado, operaciones y causa parcial, sin modificar presupuesto. |
| POST `/interno/ejecucion/{id}/cerrar` | Estado completada/parcial y causa si parcial | 200 cierre idempotente. Causa: presupuesto_textos, presupuesto_llamadas, cuota_ia, timeout_ia, validacion o acceso. Nueva operación tras cierre: 409. Repetir una operación ya registrada consulta su resultado, sin reabrir ejecución. |

Tipos erróneos o campos desconocidos: 422; token ausente/inválido: 401; referencia inexistente: 404; referencia de otro contexto autorizado: 403; misma clave con distinta carga o versión/cierre incompatible: 409. Respuestas no contienen secretos ni texto personal rechazado. Un fallo de IA enviado conserva su cupo consumido y se informa como parcial.

**Dueño por operación:** PHP reserva cada texto antes de n8n; n8n solicita a PHP cada reserva de llamada, una vez por intento. Los controladores no reservan adicionalmente esa llamada. PHP es la autoridad de contadores y realiza el bloqueo transaccional; n8n ejecuta el envío solo si recibe una reserva nueva autorizada. `llamada_ia` tiene estado reservada/enviada/completada/fallida/resultado_incierto y clave única por operación, ligada a ejecución, componente y hash. Si un duplicado está en curso, recuperar el estado y no enviar de nuevo. Si no se sabe si se envió, conservar consumo e incertidumbre; un reintento deliberado requiere nueva clave y cupo. Así no se promete entrega de red exactamente una vez.

Límites: la reserva 10 de textos y 5 de llamadas puede ejecutarse; el texto 11 o llamada 6 se rechaza antes de enviar. El estado general del presupuesto se representa por ambos contadores, no por un booleano ambiguo que dé por disponible una operación cuyo cupo ya se agotó.

<a id="d-14"></a>
### D-14. Migraciones en dos fases

Preparar los archivos de T-02 a T-08 sin ejecutar altas de negocio hasta completar todo el esquema:

| Archivo de fase A | Tablas |
|---|---|
| `001_catalogos.sql` | estado_evidencia, estado_vigencia |
| `002_organizacion_sede.sql` | organizacion, alias_organizacion, sede |
| `003_cargo_familia_nivel.sql` | familia, nivel, cargo, cargo_familia |
| `004_persona_vinculo_sujeto.sql` | persona, vinculo, sujeto |
| `005_fuente_afirmacion.sql` | fuente, consulta_fuente, afirmacion |
| `006_respaldos_dedup.sql` | afirmacion_fuente, registro_deduplicacion, atestacion |
| `007_canal_autoridad_expediente.sql` | canal, autoridad_compra, expediente, historial_expediente |
| `008_matriz_ejecucion_plan.sql` | celda_matriz, celda_afirmacion, ejecucion, llamada_ia, texto_ejecucion, candidato, plan, accion, accion_afirmacion, evento_accion, hito, reporte, reporte_afirmacion, evento_validacion |

Fase A crea todas las columnas, PK, CHECK e índices sin FK cruzadas pendientes. Fase B, `009_relaciones_cruzadas.sql`, agrega con `ALTER TABLE` **todas** las FK del diccionario y del ER, incluyendo respaldo de persona, sujetos tipados, versiones previas, consultas, respaldos múltiples, atestaciones, deduplicación, historial, matriz, ejecución, acciones y reportes. Cada fuente/afirmación usada se protege con `ON DELETE RESTRICT`; no usar cascadas que destruyan histórico ni desactivar comprobación de FK. La columna cargo de vínculo es opcional y se verifica organización consistente. Tras fase B, inspeccionar `information_schema` y ejecutar casos de integridad; después sembrar matriz y fixtures DEMO. No es necesario que el orden de creación de tablas resuelva ciclos si las relaciones se agregan al final.

En las FK cuyas columnas también intervienen en CHECK (como fuente de persona y sujetos tipados), conservar la restricción por defecto sin declarar acciones referenciales ON UPDATE/ON DELETE incompatibles con CHECK; no añadir cascadas. Verificar el DDL efectivo en la instancia elegida. Si una combinación concreta requiere trigger equivalente, mantener el mismo rechazo verificable y documentarlo antes de construir sobre ella. Referencia: [reglas de CHECK en MySQL](https://dev.mysql.com/doc/refman/8.4/en/create-table-check-constraints.html).

Los esqueletos pendientes de entidad se identifican como pendientes y no publican hechos sin respaldo. Para sede/alias que referencian su propia afirmación, crear entidad pendiente, sujeto y afirmación en una transacción, completar proyección y respaldo antes de confirmar. Este orden no permite que la afirmación exista sin fuente.

<a id="d-15"></a>
### D-15. Una versión actual por serie en MySQL

`serie_id` es UUID almacenado como `VARCHAR(36)`. Definir `serie_actual VARCHAR(36) GENERATED ALWAYS AS (CASE WHEN es_historico = 0 THEN serie_id ELSE NULL END) STORED` y un índice normal `UNIQUE(serie_actual)`, además de `UNIQUE(serie_id,version)`. Los históricos generan NULL; MySQL admite múltiples NULL en un índice único. No usar una cláusula WHERE de índice parcial. Se elige STORED como decisión simple de diseño, sin afirmar que MySQL sea incapaz de indexar una columna generada VIRTUAL.

El índice evita dos actuales, pero la transacción D-05 garantiza también que una sustitución fallida no deje cero actuales: bloqueo, versión esperada, marca histórica e inserción nueva se confirman o revierten juntas. T-11 prueba fallo intermedio, rollback y dos solicitudes concurrentes.

Respaldo técnico: [índices UNIQUE y valores NULL](https://dev.mysql.com/doc/refman/8.4/en/create-index.html) e [índices sobre columnas generadas](https://dev.mysql.com/doc/refman/8.4/en/create-table-secondary-indexes.html).

<a id="d-16"></a>
### D-16. Restricción condicional de personas

En MySQL con CHECK aplicado, la condición de nulidad entre columnas de la misma fila sí puede comprobarse. `es_simulada` es BOOLEAN NOT NULL y `identificador` no nulo. Usar:

```sql
CHECK (
  (es_simulada = TRUE AND identificador LIKE 'DEMO-%') OR
  (es_simulada = FALSE AND fuente_oficial_id IS NOT NULL)
)
```

Mantener `fuente_oficial_id` nullable permite la persona simulada, no una persona real sin respaldo. La FK comprueba existencia y PHP verifica que la fuente sea oficial, publique el nombre y pertenezca al cliente, con pasaje identificable. Nombre manifiestamente ficticio y exclusión de contactos siguen en `PoliticaDatosValidator`. Probar la aplicación efectiva del CHECK en la instancia MySQL seleccionada; no asumir que basta escribirlo. Si el entorno no lo aplica, fijar una instancia MySQL compatible o usar una restricción equivalente mediante trigger validado, conservando el rechazo también en PHP. Ninguna prueba acepta una persona real sin fuente.


### D-17. Motor de IA del Día 4

Para esta entrega prevalecen las [enmiendas del Día 4](../../../docs/enmiendas-dia4.md), que sustituyen el contrato del extractor por el esquema obligatorio del Documento 4, agregan tipo de fuente, extracción, descartes e idempotencia y definen el MCP de solo lectura. Las reglas VR-1 a VR-8 se ubican en la [bitácora](../../../docs/bitacora-dia4.md). El resto del diseño conserva su alcance previo.

### D-18. Agentes y orquestación del Día 5

Para esta entrega prevalecen las [enmiendas del Día 5](../../../docs/enmiendas-dia5.md): auditor determinista de vacíos en código (`app/dia5/Auditor.php`) con los cinco estados de celda y frase textual obligatoria de cierre, mapa 3×3 interactivo, agente estratega R01 por Ruta A (`app/dia5/Strategist.php` con cuatro herramientas de solo lectura bajo `preverix_mcp`, replicadas además en `mcp/servidor.py`), validador estricto del Plan R01 (`app/dia5/PlanValidator.php`), reporte exportable a PDF (`?page=reporte`) y flujo n8n de cinco nodos (`n8n/flujo_auditoria.json`) conectado a `api/auditoria.php` y `api/informe.php` sin credenciales incrustadas ni envíos externos.
