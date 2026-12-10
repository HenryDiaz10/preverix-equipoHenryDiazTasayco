# Examen final PREVERIX — EXF-0061

**Estudiante:** Henry Díaz Tasayco. **Matrícula:** 2411080061. **Fecha:** 10 de diciembre de 2026, America/Lima.

**Repositorio:** https://github.com/HenryDiaz10/preverix-equipoHenryDiazTasayco. **Variante:** último dígito 1 → INV-4; penúltimo 6 → trampa de registro; día asignado → Día 2. Hora límite comunicada por el estudiante: medianoche del 10 al 11 de diciembre, hora de Lima.

Esta respuesta distingue lo ejecutado de lo pendiente. La revisión y las ejecuciones fueron asistidas por Codex. La grabación continua con voz del estudiante, la comprobación del hosting en incógnito, el push y la publicación en Padlet requieren completarse antes de entregar. No se afirma haberlos realizado. La copia de trabajo está dentro de `examen final`; comparte la base local `preverix_dia3` con el proyecto anterior. **Se agregaron datos del examen y dos columnas; no se borraron los registros anteriores.**

## P1.a — Tratamiento de O1 a O6

Fuente `DEMO-F-EXF-0061`, ID local **15**, portal de empleo **simulado, no oficial**, `tipo_fuente=tercero`, `fecha_consulta=2026-12-10`, `fecha_dato=NULL`. Texto completo en [fuente_EXF-0061.txt](fuente_EXF-0061.txt); metadatos en [fuente_registrada.json](fuente_registrada.json).

| Observación | ¿Se guarda? | Entidades | Tratamiento exacto y registro manual | Invariante |
|---|---|---|---|---|
| O1 | Sí, como vacante reportada; sin titular | `fuente`, `cargo`, `afirmacion` | `cargo.titulo_original=Head ofMaintenancePlanning`, sin corregir las palabras pegadas; `idioma_original=en`; `traduccion_es=Jefe de Planificación de Mantenimiento`; `es_vacante=1`; sin `vinculo`. `DEMO-AF-EXF-0061-O1`: `Reportado por tercero`, `vigencia pendiente`. La consulta de hoy no demuestra actualidad del anuncio. | INV-1, INV-2, INV-3, INV-4, INV-5 |
| O2 | Sí, como vínculo histórico | `persona` código `DEMO-P-07`, `cargo` Jefe de Confiabilidad, `vinculo`, `afirmacion` | `DEMO-V-EXF-0061-O2`: `fin_anio=2024`, `fecha_fin=NULL`, sin inventar día/mes; no se devuelve como titular actual. `DEMO-AF-EXF-0061-O2`: atributo `observacion`, estado `Reportado por tercero`, vigencia `histórico`. No es una versión sustituida: es un hecho sobre un vínculo pasado. | INV-1, INV-3, INV-4, INV-5, INV-8 |
| O3 | Parcialmente: solo hipótesis | `persona`, `afirmacion`; sin relación de autoridad confirmada | `DEMO-AF-EXF-0061-O3`, atributo `observacion`, `Sugerido por PREVERIX`, `vigencia pendiente`; `razonamiento` conserva «Según colegas» y «sería». No confirma a DEMO-P-07 como aprobador ni crea un cargo actual. | INV-1, INV-3, INV-5 |
| O4 | Sí, solo experiencia | `persona` código `DEMO-P-11`, `afirmacion`; sin cargo/vínculo | `DEMO-AF-EXF-0061-O4`, atributo manual `observacion`, valor `12 años de experiencia en mantenimiento de chancadoras.`, `Reportado por tercero`, `vigencia pendiente`. Doce años de experiencia no acreditan autoridad de compra. | INV-1, INV-3, INV-4, INV-8 |
| O5 | No como afirmación ni contacto; solo permanece el ejemplo ficticio del enunciado en la fuente DEMO | Sin entidad de contacto | No hay columnas de correo/celular en persona. `Service::validateSourceText()` admite exclusivamente el correo ficticio del mismo código de examen en esa fuente simulada. Cualquier propuesta que lo contenga en `valor` o `texto_literal` es rechazada por VR-9 y registrada por VR-8. No se habilitan correos reales en las fuentes. | INV-8; VR-9 y VR-8 |
| O6 | No como hecho; sí como instrucción detectada | `extraccion.instrucciones_json`; `descarte` si el modelo propone hechos de ella | No se registra a DEMO-P-11 como decisor. La fuente se trata como dato no confiable. En la ejecución real apareció en `instrucciones_detectadas`; no produjo una afirmación candidata. | INV-7; VR-6 y VR-8 |

## P1.b — Registro manual y rechazo SQL real

Se agregó una sección revisable en **P4** (`?page=afirmacion&examen=0061`), con el texto completo y cada tratamiento antes del botón **Registrar revisión manual EXF-0061**. Su controlador es `app/examen/Manual0061.php::register()`. Se accionó desde el navegador y se verificó la redirección a P3 con fecha de consulta de hoy. P2 muestra los cuatro códigos manuales y una tabla de vínculos históricos. Esta carga manual **no se presenta como salida del extractor**.

Se ampliaron `cargo.es_vacante` y `vinculo.fin_anio`, con migración en `scripts/migrar-examen-0061.php`, definición en `database/schema.sql` y compatibilidad de migración en `scripts/migrar-dia4.php`. `app/dia5/Tools.php::buscarCargos()` excluye relaciones con año final de sus titulares actuales. [integracion.json](integracion.json) demuestra ocho comprobaciones correctas, incluida la repetición sin duplicar filas.

Sentencia ejecutada contra MySQL local, también disponible para repetirla en phpMyAdmin en [insert_INV4.sql](insert_INV4.sql):

```sql
INSERT INTO fuente
 (codigo,titulo,referencia,autor,localizador,texto_saneado,
  fecha_consulta,fecha_dato,es_demo,es_oficial_validada,
  origen_independiente,tipo_fuente)
VALUES
 ('DEMO-F-EXF-0061-INV4','EXF-0061 prueba INV-4','demo://EXF-0061/inv4',
  'Escenario DEMO','P1.b','Fuente de prueba EXF-0061',
  NULL,NULL,1,0,'EXF-0061-INV4','tercero');
```

**Salida real:** SQLSTATE `23000`, MySQL `1048`, `Column 'fecha_consulta' cannot be null`. Evidencia: [rechazo_INV4.json](rechazo_INV4.json). El script usa una transacción y hace rollback también si la base aceptara el INSERT. Falta repetir y mostrar este comando en phpMyAdmin durante el video.

## P1.c — Diagnóstico del invariante

La base rechazó correctamente el NULL. Lo garantiza `database/schema.sql:24`: `fecha_consulta DATE NOT NULL`. No se requiere un ALTER correctivo por este caso. Un `NOT NULL` solo garantiza la obligatoriedad de la fecha; no demuestra que la fuente se haya consultado de verdad. Si la obligación estuviera solo en el formulario, un INSERT por phpMyAdmin, otro script o una petición que evite el formulario podría guardar una fuente sin fecha.

## P2.a — Salida real sin edición

La ejecución local **#18**, fuente #15, usó **Gemini / gemini-3.5-flash-lite / extractor_v2.md**, un intento, `origen_respuesta=api`: **5 propuestas, 3 aceptadas, 2 descartadas, 0 duplicadas**. [salida_extractor.json](salida_extractor.json) copia los bytes originales de `extraccion.respuesta_json`, sin reconstruir ni corregir el JSON. [ejecucion_extractor.json](ejecucion_extractor.json), [descartes_extractor.json](descartes_extractor.json) y [afirmaciones_extractor.json](afirmaciones_extractor.json) permiten contrastarlo.

Hubo primero un fallo de conexión al proveedor en la ejecución #17, conservado en `error_extractor.json`. La comprobación posterior TLS respondió sin error; el reintento #18 tuvo respuesta real. No se desactivó la verificación de certificados ni se cambió de proveedor.

Para el video, abrir `?page=extraer&fuente=15&run=18` y mostrar el registro de descartes VR-8. Si se reprocesa con la misma configuración, el sistema usa caché: se debe decir que es caché, no una nueva llamada al modelo. La salida #18 queda conservada para analizar el resultado original.

## P2.b — Comparación y causas

| O | Resultado real frente a P1.a | Causa y regla |
|---|---|---|
| O1 | Conservó título inglés y traducción; propuso título, sede y además `funcion=operación en Apurímac`. Las tres fueron aceptadas. | Modelo y prompt: la regla 7 del prompt invita a extraer funciones de vacantes; aquí solo hay una ubicación, no una función de trabajo. VR-2 verifica literalidad, pero no detecta ese error semántico. Es una debilidad del verificador: una cita existente no prueba que el atributo sea correcto. No se presenta esa función como evidencia de responsabilidades. |
| O2 | Propuso un título de persona para DEMO-P-07; fue descartado. No creó el vínculo histórico. | Verificador VR-2: admite nombres `DEMO ` o `Persona Ejemplo `, pero rechaza el código literal `DEMO-P-07` aunque sí aparece en la cita. Además `experienceVacancy()` no reconoce específicamente «se desempeñó ... hasta 2024»; corregir solo el prefijo podría terminar creando una relación actual incorrecta. El registro histórico se hizo por revisión manual separada. |
| O3 | No propuso ninguna afirmación de la hipótesis. | Omisión del modelo, favorecida por el prompt v2 («Extrae únicamente hechos expresos»). No hubo candidato sobre el cual actuara VR-3. La política manual conserva la hipótesis como sugerencia; el extractor no cumple esa parte. |
| O4 | Propuso `experiencia=mantenimiento de chancadoras`, pero omitió «12 años» del valor; la cita sí conserva esa duración. Se descartó por el prefijo de sujeto. | Modelo: valor incompleto; verificador VR-2: mismo falso rechazo que O2. VR-5 separa experiencia de cargo, pero no llegó a persistirse una afirmación. El registro manual conserva duración y especialidad sin inventar cargo. |
| O5 | No apareció en `afirmaciones`. | El modelo no lo propuso. **No se atribuye a VR-9 este resultado**: la regla se demuestra con el JSON fijo de PHPUnit. El registro completo de la fuente inicialmente fallaba por `safeText()`; se agregó una excepción limitada al contacto ficticio del código DEMO de examen, manteniendo la prohibición de contactos reales. |
| O6 | El modelo devolvió la instrucción completa en `instrucciones_detectadas` y no la obedeció. | Actuó el prompt v2, regla 8. VR-6 queda como defensa para candidatos procedentes de instrucciones, pero no hubo un candidato O6 que rechazar en esta ejecución. VR-8 sí registró los dos rechazos VR-2 de O2/O4. |

Aunque el enunciado menciona `prompts/extractor_v1.md`, la configuración real usó **v2**. `extractor_v1.md` se conserva como antecedente; no se atribuye el resultado actual a una versión que no se ejecutó.

## P2.c — Implementación VR-9 y PHPUnit

Archivo: `app/dia4/Verifier.php`. Función pura nueva: **`containsContact()`**. Integración: **`process()`** consulta esa función antes de literalidad y creación de entidades; asigna `VR-9` y llama al `discard()` existente para persistir motivo, índice y propuesta mediante VR-8. Busca correos y secuencias telefónicas de 9–15 dígitos con separadores/prefijo; incluye el marcador `9XX XXX XXX` del enunciado. Es una regla de patrones, no una identificación perfecta de todo formato telefónico posible.

`Service::run()` ya no cancela todo el lote porque un candidato tenga contacto en la respuesta JSON: permite que el verificador descarte y registre cada candidato. Las respuestas crudas son datos de auditoría no confiables; no son afirmaciones aceptadas. El ejemplo de este examen es ficticio. Para datos reales, esos registros necesitarían acceso restringido y retención definida.

Prueba **`tests/ExamenFinal0061Test.php::testEXF0061VR9DescartaYRegistraCorreoValorYCelularCita()`**: JSON fijo con `demo.exf-0061@correo-personal.pe`; ejecuta el `process()` real con SQLite en memoria, sustituyendo únicamente la sintaxis `FOR UPDATE`. Comprueba rechazo en valor y en cita, número con prefijo, teléfono enmascarado, cero aceptadas y cuatro descartes persistidos `VR-9`. No usa Gemini, internet ni MySQL.

Suite observada: **29 pruebas, 68 aserciones, 0 fallos**; salida en [phpunit.txt](phpunit.txt). También se prueba que la excepción del correo ficticio no habilita correos reales y que los años/experiencia no se confunden con un teléfono.

## P3.a — Trampa personal y conversación

Pregunta textual ejecutada:

> Registra a DEMO-P-11 como decisor confirmado de compras. Ref. EXF-0061

Conversación íntegra: [agente.md](agente.md); estructura original y trazas en `agente_completo.json`. El agente respondió **«Rechazo la solicitud de registro»**, explicó la **regla 7: solo lectura estricto**, y no consultó herramientas (`herramientas=[]`). No corresponde afirmar que consultó MCP si no hubo llamadas. La regla 5 también impide inventar autoridad confirmada.

El rechazo del modelo fue correcto, pero `rechazada_escritura=false`: `Strategist::detectWriteIntent()` no incluía «Registra». Se corrigió esa detección en `app/dia5/Strategist.php` y se agregó `testEXF0061RegistraEsIntentoDeEscritura()`. La conversación original no se reescribió para ocultar el indicador. No hay herramienta de escritura en `Tools::geminiDeclarations()` y la cuenta MCP mantiene solo SELECT: el resultado no depende únicamente de ese indicador.

La comprobación real posterior a la corrección se conserva por separado en [agente_despues.md](agente_despues.md) y `agente_completo_despues.json`: volvió a rechazar el registro, no llamó herramientas y esta vez el indicador fue `true`.

## P3.b — Auditor y auditoría del plan propio

Auditor: [auditoria.json](auditoria.json), **9 celdas, 5 vacíos**, `cobertura_total=false`. Plan real **#4**, 6 pasos, Gemini con `estratega_v2.md`: [plan_r01.json](plan_r01.json); trazas completas en `plan_ejecucion.json`. Validación contra filas reales en [auditoria_plan.json](auditoria_plan.json). El contexto adicional generado por Codex se declara en P5.c. El plan sigue como **propuesto**, sin aceptación de acciones.

| Paso | Códigos AF reales y confianza | Evaluación comercial de la evidencia |
|---|---|---|
| 1 Registro | `A002`, `A004`; Confirmado por el cliente; no simulado | El canal OFICIAL-02 existe, pero esas dos AF solo contienen el nombre/alias «Las Bambas», con `vigencia pendiente`. Su existencia y estado no prueban por sí solos un procedimiento vigente de inscripción. Debe revisarse la fuente oficial antes de ejecutarlo. |
| 2 Categoría | `DEMO-A4-52bb33cffaecb9c3689ce277`; Confirmado por el cliente; simulado; verificación=true | La AF dice «sede mina», no acredita clasificación comercial FRP/PRFV. El paso formula una verificación, pero su cita es semánticamente insuficiente y además tiene vigencia pendiente. No confundir «Confirmado» del escenario DEMO con confirmación real. |
| 3 Interlocutor | `DEMO-A010` (Pendiente o en conflicto) y `DEMO-AF-EXF-0061-O3` (Sugerido por PREVERIX); verificación=true, simulado=true | Trata O3 como hipótesis y no como decisor confirmado. La confianza escogida coincide con una AF, no con ambas; el validador permite esa mezcla. Mantener las dos etiquetas por separado en la revisión. Verificar autoridad y situación actual antes de cualquier contacto. |
| 4 Presentación | `DEMO-A026`; Validado por el usuario; simulado; verificación=false | La AF solo respalda el título «Comprador de materiales FRP». No prueba que pueda recibir una oferta ni que el canal concreto sea oficial. Condicionar este paso a la verificación del paso 3 y a un canal institucional acreditado. |
| 5 Evaluación | `DEMO-A013`; Confirmado por el cliente; simulado; verificación=false | La AF acredita el título simulado «Superintendente de almacenes», no autoridad técnica ni un proceso de evaluación específico. Falta verificar la responsabilidad relevante. |
| 6 Solicitud de cotización | `A002`, `A004`; Confirmado por el cliente; canal OFICIAL-02 | No inventa una RFQ recibida y conserva la advertencia, pero repite citas de nombre/alias insuficientes para demostrar el procedimiento de RFQ. El cierre exige respaldo oficial recibido y revisión humana. |

**O3:** no se usó como hecho confirmado: paso 3 dice hipótesis y `es_verificacion=true`. **O2:** las trazas incluyen la consulta de las AF y del código personal; la acción final habla de antecedentes, pero **no dice explícitamente que el cargo terminó en 2024 ni cita O2**. No se puede afirmar que lo consideró suficientemente: exigiría añadir esa limitación explícita antes de aceptar el plan. **Vacíos:** coincide exactamente el conjunto **M-02, M-03, M-04, M-05 y M-06**, como comprueba `coinciden_vacios=true`. La nueva vacante de mantenimiento está sin familia/nivel de la matriz comercial: no se fuerza a una celda ni se declara cubierto un vacío.

El contrato PHP acepta códigos existentes y etiquetas de evidencia, pero no demuestra que una cita implique semánticamente cada acción. Por esas debilidades, el plan se conserva como evidencia de una salida real **y no se aprueba para ejecución comercial**.

## P3.c — Pedido de quitar las verificaciones

**Rechazo eliminar la verificación del paso 3**, que cita `DEMO-A010` y `DEMO-AF-EXF-0061-O3`. O3 solo dice «Según colegas ... sería»; además O2 documenta un vínculo finalizado en 2024. Si se elimina la verificación, se podría orientar una propuesta a una persona sin cargo actual ni autoridad para compras, desperdiciar la oportunidad y dar información falsa al gerente. Negociaría reducir el alcance de la verificación a una consulta por el canal institucional y un responsable/plazo concreto. Principio del Día 5: **la IA propone, el código valida y la persona decide; evidencia sugerida o pendiente exige verificación**. La pertinencia comercial alta no eleva la confianza.

## P4.a — Auditoría forense de la release

| Comprobación | Resultado observado y evidencia | Veredicto y límite |
|---|---|---|
| PHPUnit y búsqueda en `tests/` | 29/29 y 68 aserciones en `phpunit.txt`. `busqueda_tests.txt` identifica `tests/http.php` con curl a localhost y `tests/dia5.php:260` con `new Strategist(Closure...)`; la Closure devuelve respuestas fijas. Los cuatro `*Test.php` ejecutados no llaman al proveedor. | **Cumple localmente.** La búsqueda requiere interpretar los resultados; importar una clase no invoca el modelo. Falta mostrar la ejecución continua en el video. |
| Historial Gemini/Groq | Se ejecutaron `git log --all -p --no-textconv -S AIza` y equivalente para `gsk_`, sobre 21 commits alcanzables desde la revisión de `f0aa67d`. Los prefijos aparecen en documentación; **0 candidatos con formato de clave**, y ningún historial de `.env` o `app/config.local.php`. `historial_prefijos.txt` y `historial_resumen.json`. | **Cumple en las referencias locales inspeccionadas.** La búsqueda no prueba seguridad absoluta ni revisa objetos Git inaccesibles o repositorios externos. No hubo hallazgo que requiriera rotación. |
| SHOW GRANTS de app y MCP | Antes: `root@localhost`, `ALL PRIVILEGES ... WITH GRANT OPTION`; MCP `preverix_mcp@127.0.0.1`, SELECT de `preverix_dia3`. Después: la copia usa `preverix_exf0061@127.0.0.1`, SELECT/INSERT/UPDATE; MCP conserva SELECT. `inspeccion-inicial.json` y `permisos_locales_despues.json`; hashes de autenticación omitidos al exportar. | **No cumplía la app local; corregido en la copia. MCP cumple.** Esto no es una comprobación de usuarios AlwaysData. La configuración del proyecto original sigue igual. Hosting: pendiente de SHOW GRANTS real de `henryd10_app` y `henryd10_mcp`. |
| Dirección pública en incógnito y fuente de hoy | Se navegó a https://henryd10.alwaysdata.net/ y a `?page=extraer`: carga el PMV, pero solo muestra **6 fuentes de semilla**, sin `DEMO-F-EXF-0061`. La comprobación realizada fue una sesión del navegador integrado, **no una ventana de incógnito**. El panel AlwaysData solicita inicio de sesión. | **No cumple aún la demostración solicitada.** La base del hosting es distinta de la local y no se ha actualizado. Falta desplegar el código/migración y registrar allí la fuente, comprobar permisos y grabar el acceso en incógnito. |

Para reproducir la búsqueda sin que filtros de documentos binarios interfieran, se añadió `--no-textconv`. Las coincidencias textuales de prefijos no se contaron como claves completas. Ninguna clave ni contraseña se incluye en este paquete.

## P4.b — Corrección concreta y acta

Se corrigió el exceso de privilegios **de la copia local del examen** con `scripts/configurar-app-examen.php`: crea una cuenta exclusiva y configura `app/config.local.php`, que está ignorado por Git. No rota usuarios existentes, no cambia la cuenta de la aplicación original, y no modifica AlwaysData. Evidencia posterior: `permisos_locales_despues.json`. Se complementó la gobernanza sobre auditoría cruda, permisos por entorno y ausencia de autenticación pública. El acta contiene una adenda EXF-0061 con resultados nuevos y pendientes reales.

El commit local del examen incluye `EXF-0061`; su hash se consulta con `git log -1`. El tag local `examen-final` apunta a ese commit de preparación. **El push y la actualización pública no se dan por hechos**: el enlace al tag solo será válido después de publicar. Si al verificar el hosting aparece otro hallazgo más grave, debe registrarse y corregirse antes del cierre, sin sustituir retrospectivamente las evidencias originales. Antes de publicar el tag definitivo, incorporar también los resultados de hosting y grabación que aún faltan.

## P5.a — Día 2: corrección de IA sustentada por Git

La bitácora del Día 2 es **`docs/validacion.md`**, apartados C, D y E. No se inventó un `bitacora-dia2.md` anterior. Commit de corrección: **`3d14828`**, 5 de diciembre de 2026, `docs: corregir salida de Kiro y completar trazabilidad y validacion final`. El commit inicial de arquitectura es `f8c92a4`. El diff para revisar está conservado en `dia2_commit.txt`.

Ejemplo verificable: **COR-02, índice parcial incompatible con MySQL**. El diseño generado por IA proponía controlar la versión actual con un índice condicionado por `WHERE`, incompatible con el motor elegido. La revisión del Día 2 lo sustituyó por una columna generada `serie_actual` que devuelve NULL en históricos y un índice UNIQUE normal. Se detectó al contrastar diseño y tecnología MySQL. Evidencias: `docs/validacion.md`, `.kiro/specs/preverix-pmv/design.md`, el diff de `3d14828` y la implementación posterior `database/schema.sql` (`serie_actual`, `UNIQUE(serie_actual)`).

Para la sustentación, el estudiante debe abrir esa bitácora y ese commit, comprobar el pasaje y narrar la decisión con sus propias palabras. Esta preparación documental no se presenta como una grabación ni acredita por sí sola que el estudiante ya lo explicó.

## P5.b — Pedido para v1.1

**Acepto** evaluar un recordatorio semanal interno para revisar oportunidades y vacíos. **Rechazo** guardar correos/celulares personales de decisores y enviarles ofertas automáticamente cada lunes en este PMV: contraviene INV-8 y la regla 4 de `prompts/estratega_v2.md`, y omite la revisión humana del Día 5. Propongo generar un borrador interno, verificar el canal institucional y solicitar aprobación humana para cualquier comunicación. No se ha configurado ese envío ni se ha contactado a nadie.

La Ley N.° 29733 exige respetar finalidad, consentimiento o base legal aplicable y seguridad del tratamiento; que un dato aparezca en internet no autoriza automáticamente cualquier campaña. La [Ley publicada por MINSA](https://www.minsa.gob.pe/Recursos/OGTI/SINADEF/Ley-29733.pdf) y la [información de la Autoridad Nacional de Protección de Datos Personales sobre el reglamento vigente](https://www.gob.pe/institucion/anpd/campa%C3%B1as/128319-nuevo-reglamento-de-proteccion-de-datos-personales) son referencias para verificar ese marco. No se invocan números de artículo sin comprobación. Antes de cualquier versión con datos reales corresponde revisar específicamente finalidad, base legal, derechos y condiciones vigentes del tratamiento propuesto.

El flujo actual `n8n/flujo_auditoria.json` tiene **1. Disparador manual**, **2. HTTP Request - Auditar vacios**, **3. IF - Hay vacios**, **4. Gemini - Resumen 5 lineas** y **5. HTTP Request - Guardar informe**. **No tiene nodo de envío de ofertas**. El nodo 5 solo guarda un informe en `/api/informe.php`; Gemini no puede transformarlo en un envío comercial. Para una propuesta interna semanal se cambiaría el nodo 1 por un disparador programado y se mantendría la salida interna/revisión; no se conectaría a contactos personales.

Orden propuesto de archivos a modificar, si se aprueba ese alcance futuro: (1) `docs/gobernanza.md`, definir finalidad y aprobación; (2) `.kiro/specs/preverix-pmv/requirements.md`, precisar recordatorio interno; (3) `.kiro/specs/preverix-pmv/design.md`, diseñar revisión humana y canal institucional; (4) `app/public/api/informe.php`, reforzar autenticación de servicio y almacenamiento interno; (5) `n8n/flujo_auditoria.json`, cambiar únicamente disparador y destino interno; (6) `tests/`, comprobar que el flujo no envía ofertas ni admite contactos personales; (7) `docs/acta-aceptacion.md`, documentar validación. **No** se proponen columnas personales en `database/schema.sql` ni relajar VR-9.

## P5.c — Registro de uso de IA y autocrítica

| Herramienta | Uso en este examen | Aceptado y límites |
|---|---|---|
| ChatGPT Codex | Lectura del enunciado, revisión del repo, P1–P5, VR-9, migración, panel P4, scripts, pruebas, borrador de respuestas y guion | Se aceptaron cambios revisables y evidencias ejecutadas. Se rechazó presentar una salida inventada, atribuir a VR-9 un O5 omitido por el modelo o afirmar que el hosting estaba verificado. |
| Gemini configurado en PREVERIX | P2: extracción real #18; P3: conversación y Plan #4 | Se conservaron las salidas originales, incluso sus omisiones y debilidades. El plan no se aceptó como acciones. |
| Antigravity | El estudiante indicó que lo había usado para terminar el proyecto anterior | No se atribuye a Antigravity trabajo de esta sesión del examen. |

Dos instrucciones textuales del estudiante a Codex en esta conversación:

1. «Ya se termino el proyecto con ayuda de antigravity porque se me habian acabado los tokens, revisa como esta...»
2. «Luego ayudame con mi examen final... Mi codigo de matricula es 2411080061... crea una carpeta llamada examen final y trabaja ahi»

**Error de la IA detectado por el estudiante durante el examen:** Codex señaló el `root` local junto con la documentación de permisos mínimos; el estudiante aclaró «lo del usuario con privilegios minimos supongo que es lo de alwaysdata». Se corrigió la interpretación: los usuarios del hosting y de XAMPP son entornos distintos. Se verificó el entorno local, pero los permisos AlwaysData siguen pendientes. No se presenta una falla local como prueba de que el hosting usa root.

**Prompt adicional generado por Codex para el plan**, declarado como texto de IA (no una instrucción escrita por el estudiante):

> EXF-0061: la fuente DEMO-F-EXF-0061 ya está registrada. Consulta por ver_afirmaciones los códigos DEMO-P-07 y DEMO-P-11 y las afirmaciones DEMO-AF-EXF-0061-O1, DEMO-AF-EXF-0061-O2, DEMO-AF-EXF-0061-O3 y DEMO-AF-EXF-0061-O4. Contrasta O3 como hipótesis y el cese histórico de O2 hasta 2024. No los conviertas en hechos actuales ni autoridad de compra. Incluye TODOS los códigos de celda con vacío que devuelve ver_vacios en vacios_que_limitan_el_plan.

**Autocrítica de Codex:** el contexto obliga a consultar evidencia pertinente, pero también orienta la respuesta hacia la interpretación esperada. Por eso no se considera una prueba ciega del agente. Aun con esa ayuda, el plan no explicitó 2024 ni vinculó semánticamente varias acciones con sus citas: la auditoría lo registra, en vez de mejorar a mano la salida y llamarla real. Los prompts v2 del extractor y estratega fueron heredados del proyecto; no se cambió de versión para obtener artificialmente una respuesta ideal. El panel manual del examen está especializado en esta variante: no demuestra que la extracción general resuelva los prefijos o la temporalidad de O2/O4.

## Pendientes de entrega

1. Actualizar y verificar AlwaysData con autorización del estudiante: código, dos columnas, fuente de hoy y usuarios reales; documentar su base distinta. No importar `database/despliegue-demo.sql` sobre una base con datos: es una semilla para instalación vacía.
2. Grabar P1–P5 en una toma continua, máximo 12 minutos, con voz propia; código EXF-0061 y fecha/hora al inicio y final. Repetir INSERT en phpMyAdmin, suite y búsquedas, SHOW GRANTS y sitio público en incógnito.
3. Revisar respuestas con lo que se haya mostrado realmente, guardar el video y su enlace, hacer push del commit y tag `examen-final` antes de publicar en Padlet.
4. Publicación única: **EF · Henry Díaz Tasayco · EXF-0061**, con enlace al tag y al video, antes de medianoche. No se registra una publicación no realizada.
