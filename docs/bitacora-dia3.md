# Bitácora del Día 3

Equipo individual: Henry Díaz Tasayco. Fecha: 2026-12-06, America/Lima. Herramientas de implementación y validación: agente de programación, consulta web de fuentes oficiales, PHP 8.2.12 y MariaDB 10.4.32 de XAMPP, Git, navegador y phpMyAdmin 5.2.1.

## A. Prompts técnicos de trabajo

**Herramienta de destino de los prompts: Agente de programación VSC.** Los textos siguientes permiten reproducir las etapas sobre la especificación y revisar los archivos entregados. La evidencia de las operaciones comprobadas se conserva en los reportes SQL, HTTP y de revisión visual.

### A1. Prompt base para el esquema

Texto base de la consigna, con el corchete de mecanismos completado:

```text
Lee .kiro/specs/preverix-pmv/design.md y .kiro/steering/reglas-preverix.md. Genera database/schema.sql para MySQL sobre XAMPP con las nueve entidades del diseño.
Haz cumplir en la base, con restricciones, los invariantes INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8, con estos mecanismos:
INV-1: en la tabla de afirmaciones, referencia a la fuente obligatoria (NOT NULL) y con clave foránea.
INV-2: en cargos, título original, idioma del título y traducción en tres campos separados; traducción nullable.
INV-3: cargo, persona y vínculo como tablas distintas; cargo nullable en vínculo; persona sin campo de cargo.
INV-4: fecha de consulta obligatoria y fecha del dato nullable en fuentes.
INV-5: estado de evidencia y vigencia como ENUM o CHECK, con exactamente los siete y los tres valores del caso.
INV-6: número de versión e indicador de histórico en afirmaciones; la aplicación inserta una versión nueva y nunca actualiza el valor de una afirmación existente.
INV-8: código que empieza por DEMO- en todo registro simulado; sin columnas de correo ni de teléfono.
No agregues tablas ni campos que no estén en el diseño. Antes de escribir el archivo, lista cada invariante con la restricción que usarás y espera mi confirmación.
```

Aplicación al proyecto: considerar el perfil D3 declarado en design.md y docs/enmiendas-dia3.md. La lista de restricciones se contrasta con schema.sql y las pruebas negativas; INV-7 corresponde al Día 4.

### A2. Datos semilla

```text
Lee el diseño vigente, database/schema.sql y docs/fuentes-oficiales-dia3.md. Genera database/seed.sql respetando claves foráneas, restricciones e inserción ordenada.
Incluye como mínimo: una organización real con razón social, nombre comercial, alias español e inglés y dominio oficial; seis fuentes, tres oficiales reales con enlace y fecha de consulta y tres DEMO; diez cargos en al menos tres familias y tres niveles, dos títulos ingleses con traducción y dos cargos sin titular; ocho personas exclusivamente simuladas, dos sin cargo conocido; ocho vínculos, seis con cargo y dos con cargo nulo; veinticinco afirmaciones distintas, cubriendo siete estados y tres vigencias, con tres afirmaciones de organización respaldadas por fuentes oficiales y una serie con dos versiones; nueve celdas del D0; un expediente; seis acciones R01 pendientes: registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización.
Usa únicamente los datos reales de organización documentados en las tres fuentes aportadas. No inventes personas reales, cargos reales ni fechas del dato. Todo registro simulado debe tener código DEMO-; las afirmaciones de sujetos simulados usan fuentes simuladas. No atribuyas información inventada a una fuente oficial. Conserva separados fecha del dato y fecha de consulta.
Entrega consultas de conteo para verificar cada mínimo y señala los identificadores útiles para V1–V5.
```

Herramientas de comprobación: terminal PHP/MySQL de XAMPP y phpMyAdmin. Resultado documentado: importación limpia con 25 series y 26 filas de afirmaciones.

### A3. P1 — Ficha de expediente

```text
Construye P1 de la aplicación PHP sin frameworks, a partir del diseño vigente del Día 3. Debe crear y editar la ficha del caso y validar en cliente y servidor los campos cliente, país, oferta y objetivo. Conserva las decisiones del D0 y muestra la matriz y las seis acciones R01 pendientes, sin afirmar que se recibió una RFQ.
Accede a MySQL mediante PDO y sentencias preparadas. Guarda las credenciales fuera de la raíz pública, en un archivo ignorado por Git; entrega config.example.php sin credenciales reales. Escapa la salida HTML y protege los POST con CSRF. Comprueba que los cambios persisten al recargar.
Al terminar, indica el archivo y las líneas donde se valida cada campo y dónde se cumplen los invariantes aplicables.
```

Herramientas de comprobación: navegador, terminal PHP de XAMPP y pruebas HTTP. Archivo principal: app/public/index.php, ruta expediente.

### A4. P2 — Directorio

```text
Construye P2 como directorio de cargos y personas contra la base real, sin datos fijos en el código y sin frameworks. Implementa filtros por familia, nivel, estado de evidencia y vigencia. Conserva cargos sin titular y personas sin cargo mediante relaciones opcionales y LEFT JOIN.
Muestra estado y vigencia separados en cada dato, etiqueta Simulado en los registros DEMO y distingue Sugerido por PREVERIX de un hecho mediante texto, borde y color. Incluye la indicación Inferencia, no hecho confirmado. No deduzcas autoridad de compra por título o nivel ni presentes el directorio como exhaustivo.
Usa PDO con sentencias preparadas y listas cerradas para identificadores SQL. Al terminar, indica el archivo y las líneas que permiten verificar INV-3, INV-5 e INV-8 y prepara V3 y V5.
```

Herramientas de comprobación: navegador y pruebas HTTP. Archivo principal: app/public/index.php, ruta directorio.

### A5. P3 — Detalle con evidencia

```text
Construye P3 para consultar afirmaciones de cargos, personas y organización, atributo por atributo. Muestra valor, evidencia, vigencia, fuente con enlace, cita literal, localizador, fecha del dato y fecha de consulta. Los documentos DEMO deben poder consultarse localmente. Una fecha desconocida se muestra como No documentada.
Separa título original, idioma y traducción. Incorpora historial por serie con número de versión, valor conservado, fuente, autor, instante y motivo; distingue versión actual de histórica por corrección sin inferir cese laboral.
Usa PHP sin frameworks, PDO preparado y escape HTML. Al terminar, indica archivo y líneas para INV-1, INV-2, INV-4, INV-5, INV-6 e INV-8 y prepara V2.
```

Herramientas de comprobación: navegador y pruebas HTTP. Archivo principal: app/public/index.php, ruta detalle.

### A6. P4 — Registrar o corregir una afirmación

```text
Construye P4 para registrar una afirmación nueva o corregir una existente. Rechaza una fuente ausente o inexistente en el formulario, el servidor y la base. Valida sujeto, atributo permitido, cita literal, estados, fechas y coherencia entre dato DEMO y fuente DEMO. Una inferencia requiere explicación y una corroboración exige respaldo independiente.
Para corregir, abre una transacción, bloquea la versión actual con FOR UPDATE, comprueba la versión esperada, marca exclusivamente su metadata histórica e inserta la versión N+1 con anterior_id, motivo y respaldo. No sobrescribas el valor anterior. Actualiza la proyección del directorio dentro de la misma transacción; revierte todo si falla cualquier paso. Rechaza ediciones obsoletas y mantén una sola versión actual por serie.
Usa PDO preparado, CSRF, configuración local fuera del repositorio y PHP sin frameworks. Al terminar, identifica archivo y líneas de los invariantes aplicables y prepara V1 y V4.
```

Herramientas de comprobación: navegador, PHP CLI, pruebas HTTP y phpMyAdmin. Archivos: app/public/index.php y app/bootstrap.php, función guardarAfirmacion().

### A7. Revisión de invariantes y entrega

```text
Lee schema.sql, seed.sql, las cuatro pantallas, la configuración de ejemplo, .gitignore, README.md y la bitácora. Intenta romper INV-1, INV-2, INV-3, INV-4, INV-5, INV-6 e INV-8 y registra entrada, resultado esperado y resultado observado. No declares resultados que no hayas ejecutado.
Prueba una instalación limpia; todos los mínimos de semilla; INSERT sin fuente y con fuente inexistente; estados ajenos al catálogo; prefijo DEMO incorrecto; mezcla de sujeto DEMO y fuente real; UPDATE y DELETE de evidencia; corrección con nueva versión; edición obsoleta y rollback de una corrección fallida. Verifica títulos separados, vínculos opcionales, ausencia de columnas de contacto y configuración excluida de Git.
Revisa P1–P4 por HTTP y navegador, incluyendo filtros, etiquetas Simulado, distinción de inferencias, enlaces de fuente, fechas e historial. Comprueba V1 en phpMyAdmin. Actualiza únicamente resultados observados, estados de tareas y enmiendas efectivas. Informa pendientes sin marcar como terminadas las funciones de los próximos días.
```

Herramientas de comprobación: PHP CLI, MariaDB/MySQL de XAMPP, navegador, phpMyAdmin y Git. Resultados registrados: 47 comprobaciones SQL/dominio, 15 HTTP y revisión visual de P1–P4. Los mecanismos se explican en el bloque B y los cambios de diseño en el bloque D.

## B. Tres explicaciones de código y SQL

Explicaciones preparadas para estudiar y defender. El estudiante debe revisarlas y expresarlas con sus propias palabras; una redacción asistida no demuestra por sí sola comprensión personal.

### B1. Fuente obligatoria — INV-1

En la tabla afirmacion de `database/schema.sql`:

```sql
fuente_id INT NOT NULL,
FOREIGN KEY (fuente_id) REFERENCES fuente(id) ON DELETE RESTRICT
```

NOT NULL exige fuente. La FK exige que exista e impide borrar una fuente utilizada. Así falla también una inserción directa, sin depender del formulario. PHP valida primero para dar un mensaje comprensible. V1 se comprobó en servicio, HTTP, formulario y phpMyAdmin; este último devolvió **1048: fuente_id no puede ser nula**, sin guardar la fila inválida.

### B2. Separación de títulos, personas y relaciones — INV-2 e INV-3

```sql
-- cargo
titulo_original VARCHAR(180) NOT NULL,
idioma_original ENUM('es','en') NOT NULL,
traduccion_es VARCHAR(180) NULL

-- vinculo
persona_id INT NOT NULL,
cargo_id INT NULL
```

Cargo y persona existen por separado; el vínculo representa su relación. Un cargo sin vínculo existe sin titular. Un vínculo con cargo nulo conserva una persona cuyo cargo se desconoce. Persona no tiene una columna cargo. P2 usa LEFT JOIN para conservar vacíos. Original inglés y traducción son campos diferentes en P3; la traducción no sustituye el título ni acredita autoridad de compra.

### B3. Versionado transaccional — INV-6

Resumen del flujo real de `guardarAfirmacion()` en `app/bootstrap.php`:

```php
$pdo->beginTransaction();
// SELECT de versión actual FOR UPDATE y comprobación de versión esperada.
// UPDATE exclusivo de es_historico=1 en la versión sustituida.
// INSERT de versión N+1, misma serie y anterior_id.
// Actualización de la proyección del directorio cuando corresponde.
$pdo->commit();
// Ante cualquier excepción: rollBack().
```

La versión bloqueada se compara con la esperada para rechazar una edición obsoleta. Su valor no cambia: se marca histórica e inserta una fila nueva. Si falla algo se revierte todo y la anterior sigue actual. Un índice único sobre `serie_actual` impide dos actuales; un trigger bloquea UPDATE de contenido y DELETE. El histórico por corrección no significa cese laboral. Se probaron nueva versión, contenido/fuente previos intactos, proyección, edición obsoleta y rollback. No se afirma haber probado dos clientes simultáneos; esa prueba concurrente queda pendiente para el PMV completo.

## C. Tareas realizadas, pendientes y descartadas

Estado incorporado también a tasks.md. Las tareas globales del Día 2 no se marcan completas si solo se construyó su parte D3.

| Tarea del PMV | Estado hoy | Evidencia / pendiente |
|---|---|---|
| T-01 | Parcial | XAMPP y configuración local listos; claves IA/MCP/n8n pendientes. |
| T-02 a T-08 | Perfil D3 completo; tareas globales parciales | Nueve tablas y siete invariantes; auxiliares futuros pendientes, según enmiendas. |
| T-09 | Perfil D3 completo | Todos los mínimos nuevos, matriz y acciones. |
| T-10 y T-11 | Núcleo D3 completo; alcance global parcial | PDO, escritura versionada, bloqueo, versión esperada y rollback; repositorios separados/permisos futuros pendientes. |
| T-12 y T-13 | Parcial | Validación, contactos, ámbito DEMO, cita y estados. Contratos IA, candidatos, deduplicación y atestación independiente pendientes. |
| T-14 | Parcial | Directorio y ficha funcionales; puertas R00/R01 completas pendientes. |
| T-15 a T-17 | Pendiente | Ejecuciones, MCP y n8n para integración posterior. |
| T-18 y T-19 | Parcial | Rutas de ficha, directorio, detalle y afirmaciones; controladores separados/editor de fuentes/matriz pendientes. |
| T-20 a T-22 | Pendiente | Extractor, auditor, plan generado y cierre oficial de hitos. |
| T-23 | P1 D3 completa; tarea global parcial | Crear/editar/validar; puertas completas pendientes. |
| T-24 | P3/P4 D3 completas; tarea global parcial | Fuentes, fechas, estados, historial y corrección; editor de fuentes/atestación separados pendientes. |
| T-25 | P2 D3 completa; tarea global parcial | Cuatro filtros, vacíos y etiquetas; mapa pendiente. |
| T-26 a T-28 | Pendiente | Extractor, auditoría IA y plan generado. Semilla de matriz/acciones ya existe. |
| T-29 | Parcial | Historial en P3; reporte PDF con instantánea pendiente. |
| T-30 | Verificación D3 completa; tarea global parcial | 47 SQL/dominio, 15 HTTP y revisión real de navegador. Los casos IA futuros no se declaran aprobados. |

Descartados para esta entrega: frameworks, personas reales, columnas de contacto, datos fijos en sustitución de MySQL y modificación de horas de commits; contradicen las reglas o la trazabilidad. Las capacidades de días siguientes se posponen y conservan su especificación.

## D. Enmiendas al diseño

[Registro antes/ahora/razón](enmiendas-dia3.md), D3-01 a D3-11. La cabecera de design.md remite al perfil vigente. Cambios: nueve tablas, CHECK de estados, país, códigos DEMO, personas exclusivamente ficticias, cuatro pantallas D3, configuración fuera de raíz pública y versionado con trigger/transacción. Se declaran simplificaciones y pendientes.

Incidencia real: la primera importación detectó mezcla de `utf8mb4_unicode_ci` y `utf8mb4_general_ci`. Se fijó `COLLATE=utf8mb4_unicode_ci` en todas las tablas y se verificó posteriormente la importación limpia en base temporal. Los archivos finales no requieren el arreglo manual inicial.

La revisión adicional reforzó comparaciones binarias en estados, prefijo DEMO e inmutabilidad: un cotejamiento que ignora mayúsculas no debe permitir cambiar contenido histórico ni aceptar etiquetas distintas. Se añadieron tres pruebas negativas y la instalación limpia final pasó 47 comprobaciones. La base local recibió los mismos controles sin borrar el ensayo; se verificaron sus cuatro triggers activos, cero filas del INSERT inválido y versiones iniciales de las afirmaciones 6 y 24 preparadas para el video. Las reglas de steering también remiten expresamente al perfil D3.

## E. Tres fuentes oficiales

Consulta real: **2026-12-06, America/Lima**.

1. [Política de privacidad](https://www.lasbambas.com/terminos-terminos-y-condiciones): razón social en sección II y dominio en sección I. Última modificación publicada 2023-12-20, con vigencia pendiente por antigüedad.
2. [Proveedores, español](https://www.lasbambas.com/index.php/proveedores): marca/nombre comercial y alias español. Fecha del dato no documentada; consulta registrada por separado.
3. [Suppliers, inglés](https://www.lasbambas.com/accesos-directos-suppliers): alias inglés conservado como Las Bambas. Fecha del dato no documentada.

[Detalle de fuentes](fuentes-oficiales-dia3.md). Comparten origen organizacional y no se tratan como independientes. Personas, cargos y vínculos DEMO usan fuentes DEMO. No hubo extracción de redes sociales ni contactos.

## Registro de revisión visual y entrega

Revisión real del 2026-12-06, contra la aplicación ejecutándose:

- P1: país vacío bloqueado; expediente 2 creado y editado; persistencia al recargar, nueve celdas y seis acciones pendientes.
- P2: 18 registros iniciales; filtros combinados; seis vacíos (cuatro cargos, dos personas); Confirmado y Sugerido distintos en texto y estilo.
- P3: Supply Chain Manager, idioma inglés y traducción separados; fuentes, fechas y versiones consultables.
- P4: fuente vacía bloqueada por navegador. Se agregó una observación al cargo 10 y se corrigió: v2 actual/v1 histórica. Las dos filas adicionales permanecen como evidencia del ensayo; no se confunden con la semilla limpia de 26 filas.
- phpMyAdmin: ejecución real del INSERT V1; error 1048, sin fila inválida.
- Distribución estrecha y escritorio 1440 × 900 revisadas; tablas desplazables en anchos pequeños.

Reportes: [47 SQL/dominio](pruebas-dia3.md), [15 HTTP](pruebas-http-dia3.md). [Guion](guion-video-dia3.md).
