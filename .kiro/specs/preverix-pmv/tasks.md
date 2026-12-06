# Tareas de implementación — PREVERIX PMV

> Actualización Día 3, 2026-12-06: el estado actual y los pendientes están en la sección C de [bitácora D3](../../../docs/bitacora-dia3.md). El núcleo D3 (schema, seed, cuatro pantallas y verificación) está construido. La lista original de abajo corresponde al PMV completo; su frase «Ninguna tarea está ejecutada» registra el estado del Día 2 y no describe el avance actual. Las tareas globales parcialmente implementadas no se marcan completas. El perfil implementado se define en [enmiendas D3](../../../docs/enmiendas-dia3.md).

Responsable: Henry Díaz Tasayco. Base: [design.md](design.md) y [requirements.md](requirements.md). Versión: Día 2.

Ninguna tarea está ejecutada. Las tareas se ordenan por dependencia: infraestructura → modelo de datos → servicios de dominio → orquestación e IA → interfaz → reporte. Cada tarea indica sus requisitos asociados y su resultado de aceptación observable.

Generación: Kiro, a partir de los borradores de requisitos y diseño de Codex; revisión y correcciones registradas en `docs/validacion.md`. No confundir crear esta lista con ejecutar sus tareas.

## Dependencias explícitas

| Tarea | Depende de |
|---|---|
| T-01 | Especificación aprobada por el estudiante |
| T-02 | T-01 |
| T-03 | T-02 |
| T-04 | T-03; preparar fase A sin FK a futuras tablas |
| T-05 | T-04; preparar fase A sin FK a futuras tablas |
| T-06 | T-05 |
| T-07 | T-06 |
| T-08 | T-02 a T-07; agregar fase B con FK cruzadas y ejecutar el conjunto |
| T-09 | T-08; semillas después de restricciones completas |
| T-10 | T-08 |
| T-11 | T-10 |
| T-12 | T-08 |
| T-13 | T-11, T-12 |
| T-14 | T-09, T-13 |
| T-15 | T-08 |
| T-16 | T-14; vistas de lectura y cuenta SELECT |
| T-17 | T-12, T-15, T-16; completar integración al existir endpoints T-18/T-21 |
| T-18 | T-10, T-12, T-14 |
| T-19 | T-11, T-13, T-14 |
| T-20 | T-12, T-13, T-15, T-17, T-18 |
| T-21 | T-12, T-15, T-16, T-17, T-18 |
| T-22 | T-14, T-19, T-21 |
| T-23 | T-18, T-22 |
| T-24 | T-18, T-19 |
| T-25 | T-19 |
| T-26 | T-20 |
| T-27 | T-19, T-21 |
| T-28 | T-21, T-22 |
| T-29 | T-19, T-21, T-28 |
| T-30 | T-01 a T-29; ejecutar PA-01 a PA-12 sobre la aplicación construida |

**Migraciones en dos fases:** T-02 a T-08 preparan primero todas las tablas, columnas, CHECK e índices (fase A); solo cuando todas existen, `009_relaciones_cruzadas.sql` agrega con `ALTER TABLE` las FK entre tablas (fase B). Así se resuelven `persona → fuente`, `sujeto → canal/autoridad`, alias/sede → afirmación y las demás referencias cruzadas sin desactivar la integridad referencial. La aceptación de integridad de T-02 a T-08 se comprueba al ejecutar el conjunto completo, no un archivo aislado con referencias aún no creadas.

---

## Bloque 1 — Entorno y base de datos

<a id="t-01"></a>
- [ ] **T-01. Configurar entorno XAMPP y variables de entorno**

**Requisitos:** R-09  
**Controles de diseño:** tech.md (stack obligatorio)

Crear `.env.example` con nombres y valores ficticios para `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`, `GEMINI_API_KEY`, `MCP_TOKEN`, `N8N_WEBHOOK_URL` y `N8N_WEBHOOK_TOKEN`. Crear `config/env.php` que cargue las variables con `getenv()` y lance excepción si alguna clave obligatoria falta. Verificar que `.env` está en `.gitignore`.

**Resultado de aceptación:** `config/env.php` lanza excepción al faltar una clave; `.env` no aparece en `git status`; `.env.example` no contiene valores reales.

---

<a id="t-02"></a>
- [ ] **T-02. Crear migraciones de catálogos y tablas base**

**Requisitos:** R-01, R-04, R-06, R-11  
**Controles de diseño:** D-01, D-03, D-04

Crear `database/migrations/001_catalogos.sql` con tablas `estado_evidencia` (siete filas exactas del steering) y `estado_vigencia` (tres filas exactas). Crear `database/migrations/002_organizacion_sede.sql` con tablas `organizacion`, `alias_organizacion` y `sede` con sus restricciones. Todas las tablas usan InnoDB, `utf8mb4_unicode_ci` y claves foráneas activas.

**Resultado de aceptación:** Las migraciones corren sin error en MySQL; `SELECT COUNT(*) FROM estado_evidencia` devuelve 7; `SELECT COUNT(*) FROM estado_vigencia` devuelve 3; insertar un valor ajeno en `estado_evidencia` falla por restricción.

---

<a id="t-03"></a>
- [ ] **T-03. Crear migraciones de cargo, familia, nivel y relaciones N:M**

**Requisitos:** R-02, R-13, R-16  
**Controles de diseño:** D-02, D-08

Crear `database/migrations/003_cargo_familia_nivel.sql` con tablas `familia`, `nivel`, `cargo` (`titulo_original NOT NULL`, `idioma_original NOT NULL`, `traduccion_es` nullable, FK a `organizacion` y a `sede` nullable), y `cargo_familia` (`UNIQUE(cargo_id, familia_id)`, campo `justificacion NOT NULL`). Sembrar en `database/seeds/001_matriz_d0.sql` las tres familias y tres niveles del D0 F.

**Resultado de aceptación:** `cargo` admite `sede_id NULL`; insertar cargo sin `titulo_original` falla; `cargo_familia` rechaza duplicados (cargo_id, familia_id); la semilla crea exactamente 3 familias y 3 niveles.

---

<a id="t-04"></a>
- [ ] **T-04. Crear migraciones de persona, vínculo y sujeto**

**Requisitos:** R-02, R-07  
**Controles de diseño:** D-02, D-06

Crear `database/migrations/004_persona_vinculo_sujeto.sql`. Tabla `persona`: `identificador UNIQUE`, `nombre NOT NULL`, `es_simulada BOOLEAN NOT NULL`, `fuente_oficial_id` FK nullable; `CHECK` que simulada implica `identificador LIKE 'DEMO-%'`; sin columnas de correo ni teléfono. Tabla `vinculo`: `persona_id` y `organizacion_id NOT NULL`; `cargo_id`, `fecha_inicio`, `fecha_fin` nullable; `CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)`. Tabla `sujeto`: `tipo NOT NULL`, exactamente una FK no nula entre organización, sede, cargo, persona, vínculo, canal y autoridad, validado por `CHECK` y `UNIQUE` por FK.

Agregar además `CHECK ((es_simulada = TRUE AND identificador LIKE 'DEMO-%') OR (es_simulada = FALSE AND fuente_oficial_id IS NOT NULL))`. La oficialidad y el respaldo del nombre los verifica PHP; una FK existente no prueba por sí sola que la fuente sea oficial. Las FK a tablas futuras se agregan en fase B de T-08.

**Resultado de aceptación:** Insertar persona real sin `fuente_oficial_id` falla el CHECK; persona con fuente externa falla en el servicio; persona simulada sin prefijo `DEMO-` falla el CHECK. `vinculo` acepta `cargo_id NULL`; persona sin vínculos y cargo sin titular son válidos; `sujeto` rechaza dos FK no nulas y tipo que no corresponda a la única FK elegida.

---

<a id="t-05"></a>
- [ ] **T-05. Crear migraciones de fuente, consulta y afirmación**

**Requisitos:** R-01, R-05, R-06, R-12  
**Controles de diseño:** D-01, D-03, D-05

Crear `database/migrations/005_fuente_afirmacion.sql`. Tabla `fuente`: `referencia NOT NULL`, `fecha_consulta DATE NOT NULL`, `fecha_dato DATE` nullable, `es_oficial_validada BOOLEAN`, `es_demo BOOLEAN`, `hash_texto`, `texto_saneado` y `origen_independiente`. Tabla `consulta_fuente`: append-only con `fuente_id`, `consultada_en DATETIME` UTC, `fecha_consulta DATE`, `resultado` y `motivo`. Tabla `afirmacion`: `sujeto_id FK NOT NULL`, `atributo NOT NULL`, `valor NOT NULL`, `fuente_id FK NOT NULL` (`ON DELETE RESTRICT`), `texto_literal NOT NULL`, `fecha_dato DATE` nullable, `estado_evidencia_id FK NOT NULL`, `estado_vigencia_id FK NOT NULL`, `serie_id NOT NULL`, `version INT NOT NULL`, `anterior_id FK` nullable auto-referencia, `es_historico BOOLEAN NOT NULL DEFAULT FALSE`, `es_inferencia BOOLEAN`, `es_demo BOOLEAN`; columna generada `serie_actual`; `UNIQUE(serie_id, version)`; índice `UNIQUE(serie_actual)` normal de MySQL (múltiples NULL para históricos), sin cláusula WHERE.

Usar `serie_actual VARCHAR(36) GENERATED ALWAYS AS (CASE WHEN es_historico = 0 THEN serie_id ELSE NULL END) STORED` y un índice `UNIQUE(serie_actual)` normal de MySQL. Esta decisión sustituye la propuesta inicial de índice parcial: los históricos producen NULL y el índice admite múltiples NULL. No usar índice con cláusula WHERE. Agregar las FK cruzadas en fase B.

**Resultado de aceptación:** Tras fase B, insertar afirmación sin `fuente_id` falla por NOT NULL y con fuente inexistente falla por FK. `UNIQUE(serie_id, version)` rechaza duplicado; `UNIQUE(serie_actual)` rechaza dos actuales de una serie y admite varias históricas con NULL. Ejecutar la migración en MySQL real.

---

<a id="t-06"></a>
- [ ] **T-06. Crear migraciones de respaldos múltiples, deduplicación y atestación**

**Requisitos:** R-05, R-12  
**Controles de diseño:** D-04, D-05

Crear `database/migrations/006_respaldos_dedup.sql`. Tabla `afirmacion_fuente`: PK compuesta `(afirmacion_id, fuente_id)`, `pasaje NOT NULL`, `localizador`, `evaluacion_independencia`, `revisor`, `fecha DATE`. Tabla `registro_deduplicacion`: `huella UNIQUE NOT NULL`, `afirmacion_id FK`, campos originales para cotejo de colisión. Tabla `atestacion`: `afirmacion_id FK NOT NULL`, `usuario_local NOT NULL`, `fecha DATE NOT NULL`, `motivo NOT NULL`.

**Resultado de aceptación:** `afirmacion_fuente` rechaza el mismo par (afirmacion_id, fuente_id) dos veces; `registro_deduplicacion.huella` es única; `atestacion` admite múltiples registros para la misma afirmación.

---

<a id="t-07"></a>
- [ ] **T-07. Crear migraciones de canal, autoridad y expediente**

**Requisitos:** R-08, R-09, R-10  
**Controles de diseño:** D-02, D-10

Crear `database/migrations/007_canal_autoridad_expediente.sql`. Tabla `canal`: `organizacion_id FK NOT NULL`, `tipo` en (`pagina_institucional`, `portal_proveedores`), `url NOT NULL`, `fuente_respaldo_id FK NOT NULL`; sin correo ni teléfono. Tabla `autoridad_compra`: `vinculo_id FK NOT NULL`, `alcance`, `afirmacion_id FK NOT NULL`. Tabla `expediente`: `organizacion_id FK NOT NULL`, `oferta NOT NULL`, `ruta NOT NULL`, `objetivo NOT NULL`, `profundidad DEFAULT 'estándar'`, `modo DEFAULT 'desde cero'`, `formato_reporte DEFAULT 'PDF'`, campos de justificación del D0. Tabla `historial_expediente`: append-only con campo, valor anterior/nuevo saneados, autor, instante y motivo.

**Resultado de aceptación:** `canal` rechaza fila sin `fuente_respaldo_id`; `autoridad_compra` rechaza fila sin `afirmacion_id`; `expediente` persiste los tres defaults; el usuario operativo no puede actualizar ni borrar registros de `historial_expediente`.

---

<a id="t-08"></a>
- [ ] **T-08. Crear migraciones de matriz, ejecución y seguimiento**

**Requisitos:** R-16, R-17, R-18, R-20, R-21  
**Controles de diseño:** D-08, D-09, D-10

Crear `database/migrations/008_matriz_ejecucion_plan.sql`. Tabla `celda_matriz`: `UNIQUE(expediente_id, familia_id, nivel_id)`, `aplicable BOOLEAN NOT NULL`, `prioridad` en (`P1`,`P2`,`P3`), `estado_investigacion` en los seis valores del diseño. Tabla `celda_afirmacion`: PK compuesta, `razon NOT NULL`. Tabla `ejecucion`: `clave_idempotencia UNIQUE NOT NULL`, `estado`, `limite_textos INT DEFAULT 10`, `limite_llamadas INT DEFAULT 5`, contadores, `causa_parcial`. Tablas `llamada_ia`, `texto_ejecucion` y `candidato` con estados y campos descritos en D-09. Tablas `plan`, `accion`, `accion_afirmacion`, `evento_accion`. Tabla `hito` con campos R00/R01 y restricción de que R01 exige `rfq_recibida=TRUE`. Tablas `reporte`, `reporte_afirmacion` y `evento_validacion`.

**Resultado de aceptación:** `celda_matriz` rechaza combinación duplicada; `ejecucion.clave_idempotencia` es única; `accion.estado` rechaza valor fuera del catálogo; `hito` permite insertar R00 sin `rfq_recibida`; `hito` rechaza R01 con `rfq_recibida=FALSE` mediante CHECK o trigger.

---

<a id="t-09"></a>
- [ ] **T-09. Sembrar matriz D0 y datos DEMO**

**Requisitos:** R-16, R-07  
**Controles de diseño:** D-08, D-06

Crear `database/seeds/002_semilla_expediente.sql` que inserte el expediente de Las Bambas con los valores del D0 (oferta FRP/PRFV, profundidad estándar, modo desde cero, PDF). Crear `database/seeds/003_demo_personas.sql` con al menos dos personas DEMO (identificadores `DEMO-001` y `DEMO-002`, nombres evidentemente ficticios, `es_simulada=TRUE`). Crear `database/seeds/004_celda_matriz.sql` con las nueve celdas M-01 a M-09 con sus prioridades del D0.

**Resultado de aceptación:** `SELECT COUNT(*) FROM celda_matriz` devuelve 9 tras la semilla; las tres celdas P1 corresponden a M-05, M-06 y M-08; las personas DEMO tienen `es_simulada=TRUE` y prefijo `DEMO-`.

---

## Bloque 2 — Capa de repositorio y servicios de dominio

<a id="t-10"></a>
- [ ] **T-10. Implementar repositorio base y FuenteRepository**

**Requisitos:** R-01, R-06  
**Controles de diseño:** D-01, D-03

Crear `src/repositories/BaseRepository.php` con PDO recibido por inyección, método `ejecutar(string $sql, array $params): PDOStatement` y manejo de excepciones. Crear `src/repositories/FuenteRepository.php` con métodos `guardar(array $datos): int`, `buscarPorId(int $id): ?array` y `agregarConsulta(int $fuenteId, array $consulta): void`. `guardar` valida que `fecha_consulta` no sea nula antes de insertar; `agregarConsulta` es append-only.

**Resultado de aceptación:** `guardar` lanza excepción si `fecha_consulta` es nula; `buscarPorId` devuelve null para ID inexistente; `agregarConsulta` no modifica la fila de `fuente`.

---

<a id="t-11"></a>
- [ ] **T-11. Implementar AfirmacionRepository y VersionadoService**

**Requisitos:** R-01, R-12  
**Controles de diseño:** D-01, D-05

Crear `src/repositories/AfirmacionRepository.php` con `guardarNueva(array $datos): int`, `buscarActual(string $serieId): ?array` y `buscarVersiones(string $serieId): array`. Crear `src/services/VersionadoService.php` con `corregir(int $afirmacionId, int $versionEsperada, array $nuevaCarga, string $motivo, string $autor): int` que ejecuta la transacción de sustitución descrita en D-05: bloquear FOR UPDATE, comparar `version_esperada`, marcar anterior como histórica, insertar versión N+1, registrar evento; revertir todo ante error.

**Resultado de aceptación:** `corregir` con `version_esperada` incorrecta lanza excepción de conflicto; la versión anterior queda con `es_historico=TRUE`; `buscarActual` devuelve solo la versión nueva; existe exactamente una versión actual por serie.

---

<a id="t-12"></a>
- [ ] **T-12. Implementar PoliticaDatosValidator y ContratoIAValidator**

**Requisitos:** R-03, R-07, R-15  
**Controles de diseño:** D-06, D-07

Crear `src/validators/PoliticaDatosValidator.php` con `validar(array $datos): void` que rechaza correo, teléfono o contacto personal en cualquier campo (lista cerrada de atributos prohibidos y regex de detección); lanza excepción con motivo saneado. Crear `src/validators/ContratoIAValidator.php` con `validarEntrada(array $payload, string $componente): void` y `validarSalida(array $respuesta, string $componente): void` que verifican versión de contrato, campos requeridos, tipos, límites de tamaño y pertenencia de referencias al expediente.

**Resultado de aceptación:** `PoliticaDatosValidator` rechaza `{'correo': 'x@x.com'}`; acepta `{'atributo': 'titulo_original', 'valor': 'Head of Procurement'}`; `ContratoIAValidator` rechaza JSON con `additionalProperties` fuera del esquema y JSON con referencias a expediente distinto.

---

<a id="t-13"></a>
- [ ] **T-13. Implementar AfirmacionService con deduplicación**

**Requisitos:** R-01, R-05, R-11, R-12  
**Controles de diseño:** D-01, D-04, D-05

Crear `src/services/AfirmacionService.php`. Método `guardar(array $datos): int` que: valida con `PoliticaDatosValidator`, verifica fuente existente y `fecha_consulta NOT NULL`, comprueba estados en catálogo, construye huella canónica, comprueba deduplicación, verifica política oficial si estado es `Confirmado por el cliente`, y persiste en transacción. Método `evaluarVigencia(array $afirmacion, DateTimeImmutable $fechaEvaluacion): string` que implementa la regla de los 90 días de D-03.

**Resultado de aceptación:** Dos llamadas con misma huella devuelven el mismo ID y agregan una consulta; `evaluarVigencia` devuelve `vigencia pendiente` para fecha_dato nula y para 91 días; devuelve `vigente con evidencia` solo con evidencia admisible a exactamente 90 días; `Confirmado por el cliente` sin fuente oficial validada lanza excepción.

---

<a id="t-14"></a>
- [ ] **T-14. Implementar DirectorioService y ExpedienteService**

**Requisitos:** R-02, R-09, R-10, R-13  
**Controles de diseño:** D-02, D-10

Crear `src/services/DirectorioService.php` con `listarCargos(int $expedienteId, ?int $familiaId, ?int $nivelId): array` que devuelve título original, traducción separada, sede o `sin determinar`, evidencia y vigencia; y `obtenerMapa(int $expedienteId): array`. Crear `src/services/ExpedienteService.php` con `crear(array $datos): int`, `editar(int $id, array $cambios, string $autor): void` que registra historial, y `verificarR00(int $id): array` que devuelve estado y lista de faltantes.

**Resultado de aceptación:** `listarCargos` incluye cargos sin titular; `editar` produce fila en `historial_expediente`; `verificarR00` devuelve `['completo' => false, 'faltantes' => [...]]` si no hay cargo oficial con evidencia admisible.

---

<a id="t-15"></a>
- [ ] **T-15. Implementar EjecucionService y control de presupuesto**

**Requisitos:** R-18  
**Controles de diseño:** D-09

Crear `src/services/EjecucionService.php` con `reservarTexto(int $ejecucionId, string $claveOperacion, string $hashTexto): array` y `reservarLlamada(int $ejecucionId, string $claveOperacion, string $componente): array` que bloquean `ejecucion FOR UPDATE`, comprueban contadores y retornan un resultado tipado: reservada, repetida, agotada o en curso. Una reserva agotada no contacta a Gemini. PHP registra cada texto a su ingreso; n8n es el único solicitante de reserva de cada llamada IA, inmediatamente antes de enviarla. Los controladores no reservan de nuevo la misma llamada. Cada operación lleva ejecución y clave idempotente; una reentrega en curso devuelve el estado existente y no envía otra solicitud. Implementar `recuperarIdempotente(string $claveOperacion): ?array` para reutilizar resultado previo. Implementar `registrarResultadoParcial(int $ejecucionId, string $causa): void`.

**Resultado de aceptación:** El undécimo texto nuevo devuelve agotada y la sexta llamada IA se bloquea antes del envío; reenviar la misma `claveOperacion` devuelve el resultado anterior sin incrementar contadores; una llamada ya enviada que falla sigue contando en el límite.

---

## Bloque 3 — Servidor MCP y orquestación n8n

<a id="t-16"></a>
- [ ] **T-16. Implementar servidor MCP Python de solo lectura**

**Requisitos:** R-03, R-19  
**Controles de diseño:** D-07

Crear `mcp/server.py` con las cuatro herramientas de D-07: `obtener_expediente(expediente_id: int)`, `consultar_directorio(expediente_id: int, familia_id: int | None, nivel_id: int | None, limite: int)`, `consultar_matriz(expediente_id: int)` y `consultar_afirmaciones(expediente_id: int, ids: list[int], incluir_historico: bool)`. Cada herramienta usa SQL fijo parametrizado sobre vistas saneadas. Usuario MySQL `preverix_mcp` con SELECT únicamente. Transporte MCP Streamable HTTP ligado a loopback con token de servicio. Sin herramienta de escritura ni SQL libre.

**Resultado de aceptación:** Llamada a `obtener_expediente` con ID autorizado devuelve ficha; llamada con ID no autorizado devuelve error de acceso; no existe herramienta de escritura ni método para ejecutar SQL arbitrario; el servidor no escucha en interfaces distintas de loopback.

---

<a id="t-17"></a>
- [ ] **T-17. Definir flujo n8n de orquestación**

**Requisitos:** R-15, R-17, R-18, R-19  
**Controles de diseño:** D-07, D-09

Crear `n8n/preverix_orquestacion.json` con el flujo exportado (sin credenciales). El flujo contiene: nodo webhook de entrada autenticado, rama extractor (texto → Gemini → validar contrato → devolver candidatos), rama auditor (celdas + afirmaciones → Gemini → validar contrato → devolver vacíos) y rama estratega (llamadas MCP → datos saneados → Gemini → validar contrato → devolver plan). Nodo de control de presupuesto antes de cada llamada a Gemini que llama al endpoint PHP de reserva. Nodo de idempotencia al inicio.

**Resultado de aceptación:** El archivo JSON es un flujo n8n válido importable; no contiene credenciales, tokens ni contraseñas con valores reales; los tres componentes están en ramas separadas; existe un nodo de control de presupuesto antes de cada llamada a Gemini.

---

## Bloque 4 — Controladores HTTP y validación de entrada

<a id="t-18"></a>
- [ ] **T-18. Implementar controladores de expediente y fuentes**

**Requisitos:** R-09, R-10, R-01, R-06  
**Controles de diseño:** D-01, D-03

Crear `src/controllers/ExpedienteController.php` con `crear()`, `editar()`, `verR00()`. Crear `src/controllers/FuenteController.php` con `guardar()` y `agregarConsulta()`. Todos los métodos validan entrada con `filter_input`, rechazan campos inesperados, llaman al servicio correspondiente y devuelven JSON con código HTTP apropiado (422 para entrada inválida, 404 para referencia inexistente, 409 para conflicto de versión, 503 para IA no disponible). Registrar en `evento_validacion` el código y motivo saneado; nunca el texto personal rechazado.

**Resultado de aceptación:** POST sin `fecha_consulta` devuelve 422; POST con `fuente_id` inexistente devuelve 404; los logs no contienen PII del campo rechazado.

---

<a id="t-19"></a>
- [ ] **T-19. Implementar controladores de afirmaciones, directorio y matriz**

**Requisitos:** R-02, R-11, R-12, R-13, R-16  
**Controles de diseño:** D-02, D-05, D-08

Crear `src/controllers/AfirmacionController.php` con `guardar()`, `corregir()` y `listar()`. Crear `src/controllers/DirectorioController.php` con `listar()` y `mapa()`. Crear `src/controllers/MatrizController.php` con `obtener()` y `actualizarCelda()`. `corregir()` llama a `VersionadoService::corregir()` y devuelve 409 ante conflicto de versión. `actualizarCelda()` exige motivo.

**Resultado de aceptación:** `corregir()` con `version_esperada` obsoleta devuelve 409; `listar()` del directorio incluye cargos sin titular con `titular: null`; `obtener()` de la matriz devuelve las nueve celdas con prioridad correcta.

---

<a id="t-20"></a>
- [ ] **T-20. Implementar controlador de extracción y revisión de candidatos**

**Requisitos:** R-03, R-07, R-15  
**Controles de diseño:** D-06, D-07

Crear `src/controllers/ExtractorController.php` con `enviar()` y `revisar()`. `enviar()`: sanear texto, verificar fuente registrada, reservar texto en `EjecucionService`, llamar al webhook n8n, devolver candidatos sin persistir. `revisar()`: recibir decisión del usuario (aprobado/rechazado con motivo), ejecutar `PoliticaDatosValidator`, verificar cita como subcadena exacta del texto saneado y, si se aprueba, llamar a `AfirmacionService::guardar()`. Excluir datos prohibidos antes de guardar candidato rechazado.

**Resultado de aceptación:** Texto con instrucción de borrado no produce escritura en base de datos; candidato con cita no presente en el texto es rechazado antes de llegar al servicio; candidato aprobado produce exactamente una afirmación; candidato rechazado conserva motivo sin PII.

---

<a id="t-21"></a>
- [ ] **T-21. Implementar controlador de auditoría y plan R01**

**Requisitos:** R-17, R-18, R-19, R-20  
**Controles de diseño:** D-07, D-08, D-09

Crear `src/controllers/AuditorController.php` con `ejecutar()` que reúne las nueve celdas y afirmaciones actuales, envía a n8n sin reservar otra vez la llamada (n8n solicita su única reserva a PHP), valida el contrato de salida (incluyendo que `cobertura_total=false`), descarta respuesta con `cobertura_total=true` y devuelve vacíos con sus tareas correctivas. Crear `src/controllers/PlanController.php` con `solicitar()` (desencadena rama estratega vía n8n), `aprobar()` (guarda plan aprobado en PHP tras validación) y `registrarAccion()`.

**Resultado de aceptación:** Respuesta de auditor con `cobertura_total=true` produce error 422 y no se muestra al usuario; plan generado con cargo null contiene tarea de investigación, no instrucción de contacto; `aprobar()` requiere usuario autenticado y actualiza estado a `aprobado`.

---

<a id="t-22"></a>
- [ ] **T-22. Implementar puerta de hito R00 y cierre R01**

**Requisitos:** R-08, R-10  
**Controles de diseño:** D-10

Crear `src/controllers/HitoController.php` con `cerrarR00()` y `cerrarR01()`. `cerrarR00()` llama a `ExpedienteService::verificarR00()` y devuelve lista de faltantes si está incompleto. `cerrarR01()` verifica los cinco controles del D0: RFQ recibida, fecha de recepción, canal oficial validado, fuente del documento y revisión humana registrada; rechaza si alguno falta o si los respaldos, canal o datos usados para acreditar ese hito son DEMO; guarda hito solo cuando todos los cinco controles pasan.

**Resultado de aceptación:** `cerrarR01()` con solo cuatro controles devuelve 422 y lista el faltante; un hito cuyo respaldo o canal usado sea DEMO devuelve error aunque los cinco controles estén presentes; una persona DEMO ajena a ese hito no invalida evidencia real independiente; `cerrarR01()` exitoso crea una fila en `hito` con `rfq_recibida=TRUE` y no marca venta.

---

## Bloque 5 — Interfaz de usuario

<a id="t-23"></a>
- [ ] **T-23. Implementar P-01: pantalla de ficha del expediente**

**Requisitos:** R-09, R-10, R-08  
**Controles de diseño:** D-10, D-11 (P-01)

Crear `public/index.php` y `public/expediente.php` con formulario de ficha: campos cliente, oferta, ruta y objetivo; visualización de profundidad, modo y formato no editables con sus justificaciones del D0; sección de estado R00 con lista de faltantes; sección de estado R01 con cinco controles y semáforo. HTML semántico, CSS propio sin framework, JavaScript sin framework para validación en cliente.

**Resultado de aceptación:** La página muestra los tres valores fijos del D0; la sección R00 indica «pendiente» cuando no hay cargo oficial; el formulario no permite seleccionar otro cliente; la página es imprimible sin que se corten los campos.

---

<a id="t-24"></a>
- [ ] **T-24. Implementar P-02: pantalla de fuentes y afirmaciones**

**Requisitos:** R-01, R-04, R-05, R-06, R-07, R-11, R-12  
**Controles de diseño:** D-01, D-03, D-04, D-05, D-11 (P-02)

Crear `public/fuentes.php` y `public/afirmaciones.php`. Formulario de fuente con `fecha_consulta` obligatoria, `fecha_dato` opcional. Tabla de afirmaciones con estado de evidencia (texto e icono) y vigencia separados; columna de versión con enlace al historial. Formulario de corrección que muestra versión actual y exige motivo. Botón de atestación que abre modal con campo de motivo, almacena sin modificar estado público. El formulario bloquea el guardado si no se ha seleccionado fuente.

**Resultado de aceptación:** Formulario sin fuente no llega al servidor (validación cliente) y el servidor rechaza igualmente (R-01.CA3); estado `Sugerido por PREVERIX` muestra etiqueta «Inferencia, no hecho confirmado»; corrección con versión obsoleta muestra conflicto sin perder la versión anterior.

---

<a id="t-25"></a>
- [ ] **T-25. Implementar P-03: directorio y mapa funcional**

**Requisitos:** R-02, R-13, R-14  
**Controles de diseño:** D-02, D-11 (P-03)

Crear `public/directorio.php` con tabla filtrable por familia y nivel; columnas: título original, traducción, sede (o «sin determinar»), evidencia, vigencia y autoridad de compra (o «pendiente»). Crear sección de mapa SVG/HTML con nodos para organización, sedes documentadas y cargos; aristas solo para vínculos respaldados; nodos sin titular con marca visual; leyenda de estados que no dependa solo del color. Aviso visible «Mapa parcial: solo refleja relaciones documentadas».

**Resultado de aceptación:** Cargo sin titular aparece en la tabla y el mapa con «sin titular»; cargo con dos familias aparece una sola vez; mapa muestra aviso de parcialidad; filtrar por familia «Compras de bienes» muestra únicamente cargos documentados asociados a esa familia; las celdas M-04, M-05 y M-06 pertenecen a la pantalla de matriz, no son cargos encontrados.

---

<a id="t-26"></a>
- [ ] **T-26. Implementar P-04: extracción y revisión de candidatos**

**Requisitos:** R-03, R-07, R-15  
**Controles de diseño:** D-06, D-07, D-11 (P-04)

Crear `public/extractor.php` con área de texto para pegar el fragmento de fuente, selector de fuente registrada, botón «Extraer» que llama a `ExtractorController::enviar()`. Panel de revisión de candidatos: por cada candidato mostrar atributo, valor propuesto, cita subrayada en el texto original, estado sugerido y botones Aprobar / Rechazar con campo de motivo. Sin guardado automático. Mostrar contadores de presupuesto (textos usados / 10, llamadas usadas / 5).

**Resultado de aceptación:** El botón «Extraer» está deshabilitado si no se ha seleccionado fuente; al aprobar, la afirmación aparece en P-02; al rechazar, el candidato queda fuera de afirmaciones y conserva una decisión rechazada con motivo saneado; no se pierde el registro de revisión; el contador de presupuesto se actualiza tras cada extracción.

---

<a id="t-27"></a>
- [ ] **T-27. Implementar P-05: matriz y auditoría**

**Requisitos:** R-16, R-17, R-18  
**Controles de diseño:** D-08, D-09, D-11 (P-05)

Crear `public/matriz.php` con tabla de las nueve celdas M-01 a M-09: columnas familia, nivel, prioridad, aplicabilidad, estado de investigación y recuento de afirmaciones admisibles. Celdas críticas muestran sus consultas manuales en ES/EN. Botón «Auditar» que llama a `AuditorController::ejecutar()` y muestra lista de vacíos con tarea correctiva. Barra de presupuesto visible. Aviso «El avance corresponde a la matriz planificada; no demuestra cobertura de toda la organización» al pie de la tabla.

**Resultado de aceptación:** Las nueve celdas aparecen con prioridades del D0; M-05, M-06 y M-08 muestran sus consultas manuales; tras auditar, cada vacío muestra celda, motivo y tarea; el aviso de no exhaustividad es visible aunque todas las celdas tengan afirmaciones.

---

<a id="t-28"></a>
- [ ] **T-28. Implementar P-06: plan R01 y seguimiento de acciones**

**Requisitos:** R-08, R-19, R-20  
**Controles de diseño:** D-10, D-11 (P-06)

Crear `public/plan.php` con botón «Generar plan» que llama a `PlanController::solicitar()`; panel de propuesta con pasos, cargo (o «por determinar»), canal (o «por determinar»), pertinencia y confianza en columnas separadas con sus motivos. Botón «Aprobar plan» que persiste mediante `PlanController::aprobar()`. Lista de acciones con formulario de seguimiento: responsable, fecha prevista, estado (cinco valores), respuesta recibida. Sin botón de envío de mensajes.

**Resultado de aceptación:** Paso con `cargo_al_que_acudir: null` muestra «por determinar» con tarea de investigación, no una URL inventada; pertinencia alta con confianza baja se muestran en columnas distintas; «Aprobar plan» requiere revisión explícita; cambiar estado de acción a «completado» no cierra R01.

---

<a id="t-29"></a>
- [ ] **T-29. Implementar P-07: historial y reporte PDF**

**Requisitos:** R-06, R-11, R-12, R-21  
**Controles de diseño:** D-11 (P-07), D-12

Crear `public/historial.php` con vista de versiones de una afirmación: tabla con número de versión, autor, instante, motivo y etiqueta «Versión histórica por corrección»; botón para comparar valor anterior y nuevo. Crear `public/reporte.php` con vista de impresión CSS (`@media print`) que incluye: ficha, directorio con títulos originales, fuentes con `fecha_dato` y `fecha_consulta`, estados, vacíos, plan, acciones, advertencias de DEMO e inferencias, versiones citadas e instante de generación. Botón «Imprimir / Guardar PDF» que llama a `window.print()`.

**Resultado de aceptación:** La vista de historial muestra «Versión histórica por corrección» para versiones sustituidas, no «cese laboral»; el reporte impreso incluye las etiquetas DEMO e «Inferencia, no hecho confirmado»; cambiar una afirmación después de generar el reporte no modifica el manifest de versiones del reporte anterior; `window.print()` produce un PDF con todos los campos visibles sin truncamiento.

---

## Bloque 6 — Pruebas de aceptación planificadas

<a id="t-30"></a>
- [ ] **T-30. Escribir casos de prueba de aceptación (PA-01 a PA-12)**

**Requisitos:** R-01 a R-21  
**Controles de diseño:** D-12

Crear `tests/aceptacion/` con un archivo por caso PA-01 a PA-12 según la tabla de D-12 en `design.md`. Cada archivo describe: entrada, estado inicial, llamada al sistema y resultado esperado verificable. Los fixtures usan datos DEMO; ningún archivo contiene hechos inventados sobre Las Bambas. Los casos PA-07 (inyección de prompt) y PA-09 (presupuesto e idempotencia) incluyen escenarios negativos explícitos.

**Resultado de aceptación:** Ejecutar los doce casos PA-01 a PA-12 contra la aplicación y MySQL construidos, registrar entrada, salida observada y evidencia del resultado; todos deben satisfacer los criterios citados. Incluir rechazo SQL sin fuente, rollback y concurrencia, controles de personas, inyección tanto en extractor como estratega, lectura MCP sin permisos de escritura, límite e idempotencia y puerta de RFQ. La mera existencia de archivos no acredita aprobación. Los fixtures no contienen claves ni datos personales reales.


## Comprobaciones transversales antes de dar por terminadas tareas futuras

- Las tablas de fuentes incluyen autor y sección/localizador como define el diseño; las semillas de celdas conservan también las consultas ES/EN de M-05, M-06 y M-08.
- Crear y revisar las entidades separadas cargo, persona y vínculo mediante los servicios de T-14/T-19, sin guardar datos descriptivos reales sin afirmación oficial asociada. Conservar el título original y no inferir autoridad.
- T-12 aplica lista cerrada de atributos y exclusión de contactos antes de enviar el texto a Gemini; la detección automática no basta para decidir oficialidad o autoría. Ante duda, revisión manual.
- T-13 debe comprobar todos los estados y respaldos de R-04/R-05, no solo Confirmado por el cliente: independencia real, política oficial, atestación separada y sugerencia visible. La fecha futura conserva vigencia pendiente; una actualización de estado crea versión.
- T-11 prueba rollback y restringe permisos de escritura de carga histórica; T-13 no reactiva duplicados históricos automáticamente. Mantener copia íntegra de respaldos de cada versión.
- T-15/T-17/T-21 siguen la sección 7 del diseño: reserva única, operación idempotente en curso, intentos fallidos contabilizados y cierre parcial con causa. Una ejecución completada no equivale a exhaustividad.
- T-21/T-28 implementan AccionService: responsable/fecha/canal o motivo por determinar, cinco estados, fuentes por paso y eventos append-only. La aprobación del plan sigue siendo una revisión del usuario único; no añadir cuentas multicliente.
- T-29 implementa ReporteService y la instantánea: versión, ficha, fuentes, dos fechas, vacíos, plan, acciones e IDs de afirmaciones. Registrar `reporte` y `reporte_afirmacion` antes de imprimir; las referencias no cambian si después se corrige el expediente.

Responsable de cada tarea: Henry Díaz Tasayco. El orden es una dependencia técnica, no una afirmación de haber realizado trabajo en días posteriores.
