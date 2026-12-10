# PREVERIX · Versión `v1.0` · Calidad, seguridad, gobernanza y demostración (Día 6)

## Examen final EXF-0061 — 10 de diciembre de 2026

Matrícula 2411080061. Copia de trabajo preparada dentro de `examen final`. [Respuestas y evidencias](docs/examen-final/respuestas.md), [guion de grabación](docs/examen-final/guion_grabacion.md), [salida original del extractor](docs/examen-final/salida_extractor.json), [conversación real](docs/examen-final/agente.md) y [Plan R01 real no aceptado](docs/examen-final/plan_r01.json).

Incluye VR-9 contra contactos en valores/citas, registro manual revisable P4 para O1–O4, vacante sin titular, año final de vínculo histórico sin inventar una fecha exacta y corrección del detector de «Registra». La suite del examen contiene 29 pruebas y 68 aserciones. La adenda del acta distingue pruebas locales y pendientes públicos.

Para una base ya instalada, un administrador debe ejecutar `scripts/migrar-examen-0061.php` o los dos ALTER equivalentes antes de servir este código. La cuenta de aplicación mínima no tiene permiso ALTER. Para una instalación nueva, `schema.sql` ya contiene las columnas y `despliegue-demo.sql` está regenerado; no importar la semilla sobre una base con datos.

Servidor de la copia: `php -S 127.0.0.1:8085 -t app/public`. P4: `http://127.0.0.1:8085/?page=afirmacion&examen=0061`. Las configuraciones `.env` y `app/config.local.php` siguen excluidas de Git. La fuente vive en la base; el tag no transporta automáticamente los datos locales al hosting.

**Pendientes:** actualización y comprobación real de AlwaysData, video continuo con voz propia, push de commit/tag y publicación en Padlet. El historial del proyecto anterior se conserva debajo.

---

Equipo individual: **Henry Díaz Tasayco**. Cierre del Reto PREVERIX (Universidad Nacional de Cañete · Inteligencia Artificial · 2026-II). Sobre el PMV de los Días 2 a 5 se incorporan **24 pruebas unitarias en PHPUnit**, batería de **5 ataques adversarios (`ATQ-1`–`ATQ-5`)**, auditoría de seguridad OWASP + IA (`S1`–`S6`), ficha de gobernanza, paquete de despliegue público sin `root` y acta de aceptación trazable.

## Ejecutar la suite de pruebas PHPUnit (`F1`)

```powershell
# Descargar phpunit.phar una sola vez (ignorado por Git):
New-Item -ItemType Directory -Force -Path tools | Out-Null
Invoke-WebRequest -UseBasicParsing -Uri 'https://phar.phpunit.de/phpunit-11.phar' -OutFile 'tools/phpunit.phar'

# Ejecutar las 24 pruebas (VR-1..VR-8, Auditor y Plan R01) sin BD ni IA:
& 'C:/xampp/php/php.exe' tools/phpunit.phar -c phpunit.xml --testdox
```

## Documentación de cierre (`v1.0`)

- [Acta de aceptación (4 partes y reflexión individual)](docs/acta-aceptacion.md)
- [Revisión de seguridad (`S1`–`S6`) y ataques (`ATQ-1`–`ATQ-5`)](docs/seguridad.md)
- [Ficha de gobernanza y datos (Ley N.° 29733 y Ley N.° 31814)](docs/gobernanza.md)
- [Guía de despliegue público sin `root`](docs/despliegue.md) y script único [`database/despliegue-demo.sql`](database/despliegue-demo.sql)
- [Bitácora del Día 6](docs/bitacora-dia6.md)
- Textos adversarios: [`tests/ataques/`](tests/ataques/) (`ATQ-1.txt` a `ATQ-5.txt`)

---

## PREVERIX · Día 5 · Agentes y orquestación

Equipo individual: **Henry Díaz Tasayco**. Continúa la base PHP/MySQL y el motor de IA del Día 4 en este mismo repositorio. Incorpora auditor determinista de vacíos en código, mapa 3 × 3 familia × nivel, agente estratega R01 (Ruta A con Gemini Function Calling y cuatro herramientas de solo lectura bajo `preverix_mcp`, también disponibles en `mcp/servidor.py`), validador estricto del Plan R01 en PHP, reporte imprimible a PDF y flujo de cinco nodos en n8n.

## Instalar o actualizar el Día 5

Con MySQL iniciado y la base del Día 4 existente (sin borrar datos ni reimportar `seed.sql`):

```powershell
& 'C:/xampp/php/php.exe' scripts/migrar-dia5.php
& 'C:/xampp/php/php.exe' -S 127.0.0.1:8083 -t app/public
```

Pantallas nuevas del Día 5:
- **Auditor y mapa 3 × 3**: [http://127.0.0.1:8083/?page=mapa](http://127.0.0.1:8083/?page=mapa) (incluye modo simulación A2 en `?page=mapa&simular=1` e informes de n8n).
- **Agente Estratega R01 (Ruta A)**: [http://127.0.0.1:8083/?page=agente](http://127.0.0.1:8083/?page=agente) (chat con trazas `SELECT`, propuesta validada de Plan R01 y botón «Aceptar plan»).
- **Reporte R01 exportable a PDF**: [http://127.0.0.1:8083/?page=reporte](http://127.0.0.1:8083/?page=reporte) (ejemplo exportado en `docs/reporte-r01.pdf`).
- **Endpoints de orquestación n8n**: `GET /api/auditoria.php` y `POST/GET /api/informe.php`.

Para levantar **n8n local** (sin exponer claves en el repositorio):

```powershell
powershell -ExecutionPolicy Bypass -File scripts/iniciar-n8n.ps1
```

Importar `n8n/flujo_auditoria.json` (cinco nodos, sin credenciales incrustadas) en [http://127.0.0.1:5678](http://127.0.0.1:5678) y ejecutar el flujo manualmente.

## Validación del Día 5

```powershell
& 'C:/xampp/php/php.exe' tests/dia5.php
.\.venv\Scripts\python.exe tests/mcp-dia5.py
```

Documentación del Día 5: [pruebas y transcripciones A1–A5](docs/pruebas-dia5.md), [bitácora](docs/bitacora-dia5.md), [enmiendas de diseño](docs/enmiendas-dia5.md), [crítica del prompt](docs/critica-estratega-v1.md), [reporte PDF](docs/reporte-r01.pdf) y [flujo n8n exportado](n8n/flujo_auditoria.json).

---

## Día 4 · Motor de IA y evidencia verificable

Equipo individual: **Henry Díaz Tasayco**. Continúa la base PHP/MySQL del Día 3 en este mismo repositorio. Incorpora extracción con Gemini, ocho reglas PHP, registro de descartes y servidor MCP Python de solo lectura.

## Instalar o actualizar el Día 4

Para una instalación nueva, completar primero la instalación del núcleo descrita más abajo. Para una base del Día 3 existente, conservar sus datos y ejecutar desde la raíz:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
& 'C:/xampp/php/php.exe' scripts/migrar-dia4.php
& 'C:/xampp/php/php.exe' scripts/registrar-fuentes-dia4.php
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r mcp/requirements.txt
& 'C:/xampp/php/php.exe' scripts/configurar-mcp.php
```

**Copiar `.env.example` solo si `.env` no existe**; no sobrescribir una configuración local con claves o la contraseña MCP. Completar `GEMINI_API_KEY` en `.env`. El modelo es configurable; se verificó disponibilidad de `gemini-3.5-flash-lite` mediante la API. No publicar claves ni el archivo `.env`.

Con MySQL iniciado, abrir la aplicación con raíz pública `app/public`:

```powershell
& 'C:/xampp/php/php.exe' -S 127.0.0.1:8083 -t app/public
```

Pantalla: [Extraer afirmaciones](http://127.0.0.1:8083/?page=extraer). Seleccionar una fuente registrada y ejecutar. Las fuentes A/B/C se registran literalmente; el script de registro no precarga afirmaciones. La pantalla muestra aceptadas con estado y fuente, propuestas descartadas con regla y motivo, instrucciones excluidas y contadores por ejecución. El directorio y el detalle muestran el original y su traducción separada, también para títulos de perfil de persona.

La IA solo propone. `app/dia4/Schema.php` valida el contrato cerrado; `app/dia4/Verifier.php` decide evidencia, vigencia, literalidad, inferencias, experiencia, vacante, instrucciones y duplicados. `Extractor::extract` realiza como máximo dos intentos si el JSON incumple el esquema. No hay reintentos en bucle ni fallback silencioso. Si se agota cuota de Gemini, configurar Groq explícitamente y declarar la contingencia en bitácora.

Reprocesar la misma fuente, proveedor, modelo y versión reutiliza una respuesta previamente validada y vuelve a ejecutar el verificador; se identifica como caché y produce cero altas para esas afirmaciones. Cambiar el prompt exige nueva versión y nueva extracción, sin sobrescribir el historial.

## Validación del Día 4

```powershell
& 'C:/xampp/php/php.exe' tests/dia4.php
.\.venv\Scripts\python.exe tests/mcp-dia4.py
& 'C:/xampp/php/php.exe' scripts/auditar-dia4.php
```

`tests/dia4.php` usa respuestas controladas y una base temporal; no presenta fixtures como respuestas de IA. `tests/mcp-dia4.py` invoca el servidor real por stdio y comprueba SELECT y rechazo de INSERT. `scripts/auditar-dia4.php` comprueba las afirmaciones de las extracciones reales de A/B/C y el reprocesado de A.

Con una clave configurada, `scripts/probar-ia-dia4.php` ejecuta el flujo real y **agrega evidencia a la base de demostración**; no es una prueba sin efectos. `scripts/modelos-gemini.php` consulta solo los nombres de modelos disponibles para la cuenta, sin imprimir la clave.

Documentación: [pruebas](docs/pruebas-dia4.md), [bitácora y ubicación de VR-1 a VR-8](docs/bitacora-dia4.md), [enmiendas de diseño](docs/enmiendas-dia4.md), [revisión crítica del prompt](docs/critica-extractor-v1.md) y [instalación/contratos MCP](mcp/README.md). La demostración desde el chat de VS Code, la grabación con voz y la publicación deben verificarse como evidencia de entrega; las pruebas automatizadas no las sustituyen.

## Núcleo del Día 3 y especificación previa

Aplicación real en **PHP y MySQL/MariaDB**, HTML/CSS/JavaScript propios, sin frameworks. Equipo individual: **Henry Díaz Tasayco**. El proyecto organiza una ruta comercial FRP/PRFV a Las Bambas mediante expediente, fuentes, afirmaciones versionadas y directorio; no garantiza venta ni cobertura exhaustiva.

## Instalación reproducible

Requisitos comprobados: XAMPP en Windows, PHP 8.2 con `pdo_mysql`, `mbstring` y sesiones; MariaDB 10.4.32 (distribución MySQL de XAMPP), InnoDB y CHECK activos. SQL previsto para MySQL 8.0.16+ o MariaDB 10.4+; ejecución verificada en MariaDB. PHP `curl` solo es necesario para la prueba HTTP.

1. Clonar y entrar en la raíz:

   ```powershell
   git clone https://github.com/HenryDiaz10/preverix-equipoHenryDiazTasayco.git
   cd preverix-equipoHenryDiazTasayco
   ```

2. Iniciar **MySQL** en XAMPP. Copiar la configuración:

   ```powershell
   Copy-Item app/config.example.php app/config.local.php
   ```

   Completar host, puerto, nombre de base, usuario y contraseña locales en `app/config.local.php`. Este archivo está ignorado por Git y fuera de la raíz pública; no subirlo. El ejemplo solo contiene marcadores ficticios.

3. En phpMyAdmin crear una base **vacía** llamada `preverix_dia3`, cotejamiento `utf8mb4_unicode_ci`. Seleccionarla e importar **primero `database/schema.sql` y después `database/seed.sql`**. No importar la auditoría ni la prueba negativa durante la instalación.

   Alternativa equivalente, desde la raíz, con permisos de creación de base:

   ```powershell
   & 'C:/xampp/php/php.exe' scripts/install.php
   ```

   El instalador crea la base de la configuración e importa ambos SQL en orden. Rechaza bases con tablas; no borra ni sobrescribe datos. Para otra instalación elegir un nombre nuevo que comience por `preverix_`.

4. Iniciar el servidor con la raíz pública correcta:

   ```powershell
   & 'C:/xampp/php/php.exe' -S 127.0.0.1:8083 -t app/public
   ```

5. Abrir **[http://127.0.0.1:8083/](http://127.0.0.1:8083/)**. Mantener esa terminal abierta. No servir la raíz completa del repositorio.

Para phpMyAdmin, usar Apache de XAMPP y `http://localhost/phpmyadmin`, o iniciar otra terminal:

```powershell
& 'C:/xampp/php/php.exe' -S 127.0.0.1:8084 -t C:/xampp/phpMyAdmin
```

En este segundo caso abrir **[http://127.0.0.1:8084/](http://127.0.0.1:8084/)**.

Después de instalar, el acceso rápido opcional es `./scripts/iniciar-preverix.ps1 -AbrirNavegador`. No importa ni reinicia datos. Los puertos 8083/8084 deben estar libres o pertenecer a estos servidores; si pertenecen a otro programa, elegir otro puerto y ajustar los enlaces. Servidores limitados a la máquina local.

## Revisión de las cuatro pantallas

La interfaz utiliza tipografía local, iconos SVG, estados con texto y color, navegación adaptable y animaciones que respetan la preferencia de movimiento reducido. [Criterios visuales y comprobaciones del frontend](docs/frontend-dia3.md).

| Pantalla | Ruta | Qué comprobar |
|---|---|---|
| P1 · Ficha | `?page=expediente` | «Nueva ficha», creación, edición y campos cliente/país/oferta/objetivo; seis hitos y matriz D0. |
| P2 · Directorio | `?page=directorio` | Cuatro filtros, cargos sin titular, personas sin cargo, DEMO e inferencias diferenciadas. |
| P3 · Detalle | `?page=detalle&tipo=cargo&id=1` | Original inglés y traducción separados, fuente enlazada, fechas e historial por atributo. |
| P4 · Registrar/corregir | `?page=afirmacion` | Fuente obligatoria, motivo y corrección por nueva versión con transacción y control de edición obsoleta. |

Todas las fichas pertenecen al mismo cliente; cada nueva ficha recibe nueve celdas y seis acciones pendientes. La importación inicial contiene una ficha; los ejercicios posteriores pueden agregar registros.

## Datos e invariantes

Semilla limpia: **1 organización, 6 fuentes (3 oficiales y 3 DEMO), 10 cargos, 8 personas, 8 vínculos, 25 afirmaciones distintas en 26 filas versionadas, 9 celdas, 1 expediente y 6 acciones pendientes**. Cuatro cargos sin titular; dos vínculos sin cargo; dos títulos ingleses con traducción; siete estados y tres vigencias.

Solo la organización y sus fuentes oficiales son reales. **Todos los cargos y las personas son simulados.** Los estados «Confirmado», «Declarado», «Corroborado» o «Validado» en registros DEMO describen un escenario ficticio; no afirman una validación real. Ningún dato inventado apunta a fuente oficial. P3/P4 permiten consultar los documentos DEMO locales.

Los alias español e inglés conservan la misma marca publicada. Las fuentes oficiales comparten origen Las Bambas: no se cuentan como independientes. [Registro de fuentes](docs/fuentes-oficiales-dia3.md).

El esquema impone INV-1/2/3/4/5/6/8 con NOT NULL, FK, CHECK, índices y triggers; [enmiendas del diseño](docs/enmiendas-dia3.md). PHP usa PDO y consultas preparadas, validación, escape HTML, CSRF, FOR UPDATE y transacciones. Identificadores SQL dinámicos proceden exclusivamente de listas cerradas. No hay columnas de correo/teléfono ni personas reales.

## Verificación

```powershell
& 'C:/xampp/php/php.exe' tests/verificar.php
& 'C:/xampp/php/php.exe' tests/http.php
```

El primer comando crea una base temporal nueva, importa ambos SQL, ejecuta **47 comprobaciones** y elimina exclusivamente esa base temporal; requiere permisos de creación/eliminación de bases de prueba. No modifica la demostración. El segundo verifica **15 respuestas HTTP** en el puerto 8083 con el servidor iniciado; sus POST son intentos rechazados.

Resultados reales: [SQL y dominio](docs/pruebas-dia3.md), [HTTP](docs/pruebas-http-dia3.md), [bitácora con revisión visual](docs/bitacora-dia3.md). Auditoría manual en `database/auditoria-semilla.sql`. V1 en `database/prueba-v1-sin-fuente.sql`: debe devolver error 1048.

Alcance construido: núcleo del Día 3. Pendientes de los siguientes días: INV-7 con extractor, Gemini, MCP, n8n, auditor, mapa, plan generado, seguimiento completo y PDF con instantánea. «PDF» en P1 conserva una decisión del D0 y no afirma que exista ya un exportador. No hubo contactos ni búsquedas masivas.

## Registro histórico de la especificación del Día 2

El apartado siguiente describe lo entregado en el Día 2; su indicación de «no aplicación» se refiere a aquella entrega. La implementación actual se documenta arriba.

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
