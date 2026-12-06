# Guion de video del Día 3

Duración objetivo: **2:50–2:58**, máximo absoluto **3:00**. Graba pantalla y tu voz; sin diapositivas ni sustitución de la aplicación por capturas. La docente no califica lo mostrado después de 3:00.

## Preparación antes de grabar

1. Abre una terminal en la raíz del repositorio e inicia la aplicación con `./scripts/iniciar-preverix.ps1`, o usa los comandos del README. Abre tu navegador habitual en `http://127.0.0.1:8083/` y phpMyAdmin en `http://127.0.0.1:8084/`. Los enlaces locales solo funcionan en tu computadora con los servidores iniciados.
2. Pantalla horizontal, preferentemente 1920 × 1080. Usa un zoom que permita leer los textos; no reduzcas tanto que las etiquetas o el error SQL resulten ilegibles. Silencia notificaciones y comprueba el micrófono en una grabación corta. Usa un grabador que capture toda la pantalla si vas a cambiar entre navegador y terminal.
3. Abre y ordena las pestañas indicadas abajo. Preparar formularios es válido; **el guardado y la ejecución SQL deben ocurrir durante la grabación**. No envíes los formularios de corrección al prepararlos.
4. En la terminal ejecuta `git log -1 --format="%h %ai %s"`; deja visible el commit real final. Abre el repositorio en GitHub y confirma que corresponde al mismo commit. No uses un hash de esta guía como si fuera el último: puede cambiar con correcciones legítimas.
5. Ensaya con cronómetro. Si corriges la afirmación durante un ensayo, su versión aumentará; para la toma final abre la versión actual desde P3. No borres historial ni reimportes SQL encima de la base existente. Puedes demostrar N→N+1; si necesitas específicamente v1→v2, usa otra afirmación todavía en v1, como especialidad del cargo 8, o una instalación nueva en otra base vacía.

### Pestañas y datos preparados

| Orden | Pestaña | Preparación |
|---|---|---|
| 1 | GitHub del repositorio y terminal con último commit | `https://github.com/HenryDiaz10/preverix-equipoHenryDiazTasayco` |
| 2 | P1 nueva ficha | `http://127.0.0.1:8083/?page=expediente&nuevo=1`. Cliente y país ya seleccionados; oferta FRP/PRFV; objetivo inicial del caso. No guardar todavía. |
| 3 | P2 directorio | `http://127.0.0.1:8083/?page=directorio`. Los dos primeros cargos muestran Confirmado y Sugerido. |
| 4 | P2 vacíos | `http://127.0.0.1:8083/?page=directorio&vacios=1`. Durante el video aplica el filtro si aún no está aplicado. Desplázate hasta ver cargo sin titular y persona sin cargo. |
| 5 | P3 original/traducción | `http://127.0.0.1:8083/?page=detalle&tipo=cargo&id=1`. Mostrar original, idioma, traducción; bajar hasta fuente y fechas. |
| 6 | P4 rechazo sin fuente | `http://127.0.0.1:8083/?page=afirmacion&corregir=6`. Dejar fuente primaria en «Selecciona una fuente», motivo «Prueba V1 sin fuente». Los demás datos vienen completos. No guardar al preparar. |
| 7 | phpMyAdmin, base preverix_dia3, pestaña SQL | Pegar el contenido de `database/prueba-v1-sin-fuente.sql`; no ejecutar todavía. |
| 8 | P4 corrección | `http://127.0.0.1:8083/?page=afirmacion&corregir=24`, si sigue actual. Valor nuevo «Tuberías PRFV», cita «Tuberías PRFV», fuente DEMO-F03, motivo «Corrección de especialidad del escenario DEMO». Conservar fecha/estado/vigencia válidos; no guardar al preparar. |

En la base entregada, el cargo 1 permanece en versión 1 para V1/V2. La especialidad de cargo 6 (afirmación 24) permanece en versión 1 para V4. La prueba visual previa agregó y corrigió otra observación del cargo 10; no modifica estas afirmaciones preparadas. Los identificadores son los de la semilla original, no datos que se deban inventar.

Para V1, usar una corrección precargada facilita que la fuente sea el único campo inválido. P4 sirve tanto para registrar como para corregir. Al intentar guardar sin fuente, el navegador debe señalar esa selección. Si usas otro formulario, completa antes todos los demás obligatorios.

## Guion cronometrado: qué mostrar y qué decir

| Tiempo | Acciones visibles | Narración sugerida |
|---|---|---|
| **0:00–0:15** | Mostrar GitHub y último commit en la terminal; cambiar a P1. | «Soy Henry Díaz Tasayco. Presento PREVERIX Día 3. Este es mi repositorio y el último commit de la entrega. La aplicación usa PHP y MySQL, con nueve entidades y evidencia versionada.» |
| **0:15–0:45** | P1: señalar cliente, país, oferta y objetivo. Clic **Crear expediente**; mostrar confirmación y campos guardados. Si alcanza, editar brevemente objetivo y guardar. | «Creo la ficha para Las Bambas, Perú, con oferta FRP/PRFV y objetivo de primera RFQ oficial. Los cuatro campos son obligatorios y los datos se guardan en la base. El plan conserva seis acciones pendientes.» |
| **0:45–1:05** | P2 sin filtros: señalar los dos primeros cargos, sus etiquetas Confirmado/Sugerido y Simulado. **V5**. | «El directorio distingue la evidencia de la vigencia. Confirmado y Sugerido se ven diferentes; la sugerencia dice “Inferencia, no hecho confirmado”. Todos estos cargos y personas llevan su etiqueta de simulación.» |
| **1:05–1:20** | P2: activar **Solo sin titular o sin cargo**, clic **Aplicar filtros**. Señalar un cargo y una persona vacíos. **V3**. | «Al filtrar, se conservan tanto cargos sin titular como personas sin cargo. La separación entre cargo, persona y vínculo evita perder estos registros.» |
| **1:20–1:55** | P3 cargo 1: señalar título inglés y traducción; bajar a fuente, fecha del dato, consulta e historial. Abrir el enlace de la fuente DEMO si puedes volver rápidamente. **V2**. | «El título original “Supply Chain Manager” y su traducción están separados. Cada atributo conserva su fuente enlazada, cita y fechas del dato y de consulta. Consultar hoy no cambia la antigüedad del dato. El historial conserva sus versiones.» |
| **1:55–2:12** | P4 sin fuente: clic **Guardar nueva versión**. Mostrar que se señala la fuente y no hay confirmación de guardado. **V1, formulario**. | «Intento guardar sin fuente: el formulario lo impide. PHP vuelve a validar aunque se omita el control del navegador.» |
| **2:12–2:30** | phpMyAdmin: clic **Continuar** para ejecutar el INSERT preparado. Mostrar error **1048, fuente_id no puede ser nula**. Si alcanza, volver brevemente al directorio para mostrarlo sin cambios. **V1, base**. | «Ahora intento la inserción directa. MySQL también la rechaza por la fuente nula; la afirmación inválida no entra a la base ni cambia el directorio.» |
| **2:30–2:57** | P4 de especialidad: señalar valor anterior/nuevo y clic **Guardar nueva versión**. En P3 bajar al historial ya expandido: mostrar v2 actual y v1 histórica, con valores distintos. **V4**. | «Corrijo la especialidad con respaldo DEMO y motivo. Se inserta la versión dos; la uno permanece histórica con su valor y fuente. La operación es transaccional: se conservan las evidencias anteriores.» |
| **2:57–3:00** | Dejar el historial visible y terminar. | «Las cinco pruebas quedan demostradas.» |

La narración es una ayuda de ensayo: explica con tus palabras y evita leer tan rápido que no se entienda. No agregues una presentación extensa ni recorras módulos de días siguientes. La prioridad es que **las cinco pruebas y sus resultados sean visibles**.

## INSERT exacto de V1

Copiar desde `database/prueba-v1-sin-fuente.sql` en la pestaña SQL de la base seleccionada:

```sql
INSERT INTO afirmacion
 (codigo,cargo_id,atributo,valor,fuente_id,texto_literal,localizador,
  estado_evidencia,vigencia,serie_id,version,es_historico,es_demo,motivo_version)
VALUES
 ('DEMO-PRUEBA-V1',1,'observacion','Supply Chain Manager',NULL,
  'Supply Chain Manager','Listado sintético del escenario',
  'Confirmado por el cliente','vigencia pendiente','DEMO-PRUEBA-V1',1,0,1,
  'Prueba negativa V1: no debe guardarse');
```

Debe fallar por fuente nula, no por otro campo obligatorio faltante. La consulta ya fue probada realmente en phpMyAdmin. Después se puede comprobar con `SELECT COUNT(*) FROM afirmacion WHERE codigo='DEMO-PRUEBA-V1';`: resultado esperado cero.

## Publicación en Padlet

Título sugerido: **D3 · Equipo Henry Díaz Tasayco · Base de evidencias PREVERIX**. Si la docente asignó un número de equipo, sustituir el nombre por ese número.

Descripción para copiar:

> Repositorio: https://github.com/HenryDiaz10/preverix-equipoHenryDiazTasayco
>
> Integrante: Henry Díaz Tasayco, modalidad individual. Responsable del esquema, datos semilla, cuatro pantallas, revisión de restricciones, pruebas y documentación, con asistencia de IA declarada en la bitácora. El video demuestra V1–V5 sobre la aplicación ejecutándose. Personas y cargos simulados identificados con DEMO-.

Adjuntar **un solo video** como archivo, enlace de YouTube no listado o Drive con acceso para cualquier persona con el enlace. Reproducirlo completo, verificar duración menor o igual a 3:00, voz legible y cinco pruebas; comprobar el enlace desde una ventana sin sesión.

Publicar preferentemente antes de **21:45** y siempre antes de las **22:00** del día indicado por la docente. El Documento 3 no especifica la fecha calendario. La rúbrica registra un video fuera de hora como no entregado (00) y toma el último commit anterior al límite. Esta implementación no publica en Padlet ni graba tu voz.
