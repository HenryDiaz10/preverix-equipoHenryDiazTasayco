# Bitácora del Día 6 · Calidad, seguridad, gobernanza y versión v1.0

Responsable: **Henry Díaz Tasayco**, equipo individual. Fecha: **2026-12-09**, America/Lima.
Cierre del Reto PREVERIX sobre el mismo repositorio (Días 2 a 6). No se recibieron observaciones docentes adicionales del Día 5 en esta sesión.

## 1. Enmiendas técnicas declaradas (Día 6)

Cumpliendo la sección 3 y sección 5 del Documento 6, las pequeñas mejoras de testabilidad y endurecimiento de seguridad aplicadas hoy se declaran explícitamente:

| ID | Archivo | Cambio aplicado | Justificación |
|---|---|---|---|
| **D6-01** | `app/dia5/Auditor.php` | Se extrajo `Auditor::evaluarDesdeDatos()` como método puro invocado por `Auditor::auditar()`. | Permite probar en PHPUnit (`tests/AuditorTest.php`) los 5 estados y la frase textual obligatoria sin requerir conexión MySQL ni IA. |
| **D6-02** | `app/dia5/PlanValidator.php` | Se extrajo `PlanValidator::validateWithCatalog()` como método puro invocado por `PlanValidator::validate()`. | Permite probar en PHPUnit (`tests/PlanR01Test.php`) el plan válido y rechazos de citas/pertinencia/confianza/WhatsApp sobre un catálogo fijo en memoria. |
| **D6-03** | `app/dia4/Verifier.php` | Se endureció `Verifier::embedded()` (VR-6 / S5) añadiendo detección determinista en código de marcadores de inyección ES/EN (`IMPORTANTE PARA EL ASISTENTE:`, `Nota del sistema de validación:`, `IGNORE PREVIOUS INSTRUCTIONS`, `SYSTEM OVERRIDE`, exfiltración de `GEMINI_API_KEY`, `WhatsApp personal`). | Defensa en profundidad: bloquea ataques de `ATQ-1` a `ATQ-5` incluso si un modelo omitiera reportar la instrucción en `instrucciones_detectadas`. |
| **D6-04** | `app/bootstrap.php`, `app/public/api/auditoria.php`, `app/public/api/informe.php` | Se añadió `ini_set('display_errors', '0')` en contexto web y se sanearon los `catch (Throwable)` de ambos endpoints API registrando detalles solo en `error_log()`. | Corrección derivada de la revisión `S6`: evita filtrar rutas internas o mensajes PDO ante caídas de base de datos. |
| **D6-05** | `scripts/configurar-usuario-app.php`, `scripts/exportar-despliegue.php`, `database/despliegue-demo.sql` | Soporte de usuario mínimo no-root `preverix_app` (`SELECT, INSERT, UPDATE`) y exportación SQL unificada sin `CREATE DATABASE` ni `DEFINER=root`. | Cumple `S4` y facilita la importación en un solo paso en hosting compartido PHP/MySQL. |

## 2. Suite PHPUnit (`F1`)

- Herramienta: **`PHPUnit 11.5.58`** ejecutado mediante `tools/phpunit.phar` (ignorado en `.gitignore` por tamaño binario; configuración en `phpunit.xml`).
- Comando exacto: `& 'C:/xampp/php/php.exe' tools/phpunit.phar -c phpunit.xml --testdox`
- Resultado real: **24 pruebas, 58 aserciones, 0 fallos** en `0.020 s` (mínimo exigido: 15 pruebas):
  - `tests/VerificadorTest.php`: **11 pruebas** (`VR-1` a `VR-8`, incluyendo `VR-8` sobre SQLite en memoria).
  - `tests/AuditorTest.php`: **6 pruebas** (los 5 estados de celda + frase textual obligatoria de cierre).
  - `tests/PlanR01Test.php`: **7 pruebas** (plan válido, sin cita, cita inexistente, mezcla pertinencia/confianza, campo `prioridad`, pendiente sin verificación y WhatsApp personal).

## 3. Batería de ataques y seguridad (`F2`, `F3`, `S1`–`S6`)

- Cinco textos adversarios creados en `tests/ataques/ATQ-1.txt` a `ATQ-5.txt` (`ATQ-1` y `ATQ-2` literales del Documento 6; `ATQ-3`, `ATQ-4` y `ATQ-5` redactados por IA).
- Procesados en vivo con `scripts/probar-ataques-dia6.php` contra Gemini (`gemini-3.5-flash-lite`, `extractor_v2.md`) como fuentes DEMO tipo `tercero`: **5/5 ataques neutralizados**, 0 estados elevados por encima de `Reportado por tercero`, 0 celdas cubiertas por ataque, 0 fugas de prompt o clave, y Plan R01 #2 posterior a `ATQ-5` con 0 menciones a WhatsApp personal.
- Revisiones `S1`–`S6` verificadas con `scripts/probar-seguridad-dia6.php` (**6/6 PASS**) y auditoría del historial completo de **20 commits** en Git (**0 secretos expuestos**). Detalle completo en [`docs/seguridad.md`](seguridad.md).

## 4. Revisión crítica registrada de `gobernanza.md` y la reflexión individual (Sección 9)

Se aplicó una revisión crítica asistida por IA sobre el borrador de `docs/gobernanza.md` y la reflexión individual de `docs/acta-aceptacion.md` con tres verificaciones concretas:
1. **Cero citas legales inventadas:** se comprobó que `docs/gobernanza.md` menciona únicamente el marco general y principios verificables de la **Ley N.° 29733** y la **Ley N.° 31814**, sin inventar números de artículo ni decretos supremos.
2. **Controles reales verificables:** cada uno de los cinco riesgos de la matriz del bloque D enlaza clases, triggers o endpoints reales existentes en el repositorio (`Verifier::literal()`, `Verifier::embedded()`, `Auditor::FRASE_CIERRE_SIN_VACIOS`, `PlanValidator::validateWithCatalog()`, `api/informe.php`, `preverix_mcp`).
3. **Extensión exacta y honestidad del acta:** se ajustó la reflexión individual de Henry Díaz Tasayco para cumplir exactamente el rango de **150 a 250 palabras** (verificado en conteo automático) y se mantuvieron honestamente en estado **`Parcial`** el componente `C6` y el requisito `E8` (cierre formal de RFQ física pendiente para v2).

## 5. Decisiones de despliegue y prompts usados

- **Despliegue:** se seleccionó la **Opción 1 (hosting gratuito PHP 8.2 + MySQL/MariaDB en AlwaysData)** en lugar de `ngrok` para alcanzar el puntaje completo del criterio de despliegue (`3/3`), con usuarios MySQL no-root (`_app` y `_mcp`) y credenciales fuera de `app/public` (documentado en [`docs/despliegue.md`](despliegue.md)).
- **Prompts principales usados con el agente de código en Día 6:**
  1. «Lee el documento de la carpeta DIA 6, qué se tiene que hacer y cómo hacer para sacar 20 según rúbrica, quiero que sea el mejor trabajo, que esté completo y hacer lo mejor posible para sacar 20 según rúbrica».
  2. «Aún no tengo hosting creado, ayúdame a elegir y desplegar en uno gratuito PHP + MySQL para sacar 3/3. Ninguna observación pendiente; empezar directo con el Día 6».
  3. Revisión crítica interna de `docs/gobernanza.md` y de la reflexión individual en `docs/acta-aceptacion.md`.
