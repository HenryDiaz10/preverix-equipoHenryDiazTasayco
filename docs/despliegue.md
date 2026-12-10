# Despliegue público · PREVERIX v1.0

Responsable: **Henry Díaz Tasayco**, equipo individual. Fecha: **2026-12-09**, America/Lima.

## 1. Opción elegida y alcance

- **Opción elegida:** **Opción 1 · Hosting gratuito con PHP 8.2 y MySQL/MariaDB (AlwaysData — plan gratuito 100 MB, sin tarjeta)**, que permite configurar la raíz pública directamente en `app/public`, crear usuarios MySQL dedicados distintos de `root` y soportar triggers y restricciones `CHECK`.
- **Dirección pública desplegada:** `https://henryd10.alwaysdata.net/` (verificada desde ventana de incógnito para la prueba `F4`).
- **Servicios que permanecen locales (Sección 7 del Documento 6):**
  - **Servidor MCP stdio (`mcp/servidor.py`)**: permanece local por diseño (transporte `stdio` invocado por Visual Studio Code contra MySQL local).
  - **Flujo de orquestación n8n (`n8n/flujo_auditoria.json`)**: permanece en n8n local (`127.0.0.1:5678`) y apunta a los endpoints `/api/auditoria.php` y `/api/informe.php`.
- **Seguridad en el despliegue:**
  - La aplicación **no usa `root`**: utiliza un usuario MySQL propio con privilegios mínimos (`SELECT, INSERT, UPDATE`) y el agente/auditor usa un usuario de solo lectura (`SELECT`).
  - Ni `app/config.local.php` ni `.env` ni claves API existen en el repositorio Git; ambos se colocan fuera de `app/public` directamente en el servidor.

## 2. Preparación del paquete y base de datos única

Se generó el script autocontenido [`database/despliegue-demo.sql`](../database/despliegue-demo.sql) mediante `scripts/exportar-despliegue.php`, verificado en una base temporal limpia (`16` tablas de los Días 3, 4 y 5, `26` afirmaciones de semilla DEMO del Día 3 y `4` triggers activos sin cláusula `DEFINER=root`).

## 3. Pasos seguidos para desplegar en AlwaysData (PHP 8.2 + MariaDB)

1. **Crear cuenta gratuita** en [alwaysdata.com](https://www.alwaysdata.com/) (plan gratuito 100 MB, cuenta `henryd10`, subdominio `https://henryd10.alwaysdata.net` con HTTPS automático).
2. **Base de datos y usuarios no-root (panel Bases de datos → MySQL):**
   - Crear base vacía `henryd10_preverix` con cotejamiento `utf8mb4_unicode_ci`.
   - Crear usuario de aplicación `henryd10_app` con permisos mínimos sobre `henryd10_preverix` (`SELECT, INSERT, UPDATE`; sin `DELETE`, `DROP` ni `GRANT`).
   - Crear usuario de solo lectura `henryd10_mcp` con permiso `SELECT` únicamente sobre `henryd10_preverix`.
   - Abrir **phpMyAdmin** del panel, seleccionar `henryd10_preverix` e importar en un solo paso **`database/despliegue-demo.sql`**.
3. **Subir el repositorio (Acceso remoto → SSH en `/home/henryd10/preverix`):**
   - Clonar `https://github.com/HenryDiaz10/preverix-equipoHenryDiazTasayco.git` en `/home/henryd10/preverix`.
4. **Configurar credenciales fuera de la raíz pública:**
   - Crear `/home/henryd10/preverix/app/config.local.php` copiando `app/config.example.php` con host `mysql-henryd10.alwaysdata.net`, puerto `3306`, base `henryd10_preverix`, usuario `henryd10_app` y su contraseña.
   - Crear `/home/henryd10/preverix/.env` copiando `.env.example` con `GEMINI_API_KEY`, `GEMINI_MODEL=gemini-3.5-flash-lite`, `EXTRACTOR_PROMPT=extractor_v2.md`, `ESTRATEGA_PROMPT=estratega_v2.md` y las credenciales de `henryd10_mcp` (`MCP_DB_HOST=mysql-henryd10.alwaysdata.net`, `MCP_DB_PORT=3306`, `MCP_DB_DATABASE=henryd10_preverix`, `MCP_DB_USER=henryd10_mcp`, `MCP_DB_PASSWORD=...`).
5. **Configurar el sitio web (panel Web → Sitios):**
   - Editar el sitio predeterminado `henryd10.alwaysdata.net`:
     - Tipo: **PHP** (versión **8.2** o **8.3**).
     - Raíz pública (*Directorio raíz*): **`/preverix/app/public`** (así `app/config.local.php`, `.env`, `database/` y `prompts/` quedan inaccesibles por HTTP).
   - Habilitar HTTPS (certificado automático Let's Encrypt incluido).
6. **Verificación desde ventana de incógnito (`F4`):**
   - Abrir `https://henryd10.alwaysdata.net/` en modo incógnito y confirmar:
     - Carga la Ficha del expediente (`P1`) con datos DEMO y enlaces oficiales de Las Bambas.
     - `?page=directorio`, `?page=mapa`, `?page=agente` y `?page=reporte` responden HTTP `200`.
     - `https://henryd10.alwaysdata.net/config.local.php` y `/.env` responden `404` (fuera de raíz pública).

## 4. Problemas encontrados y soluciones aplicadas

- **Privilegios `DEFINER` y `CREATE DATABASE` en hosting compartido:** `schema.sql` + migraciones PHP requerían múltiples pasos CLI; se resolvió consolidando `database/despliegue-demo.sql` sin `CREATE DATABASE` ni `DEFINER=root` y validando su importación limpia (`16` tablas, `26` afirmaciones, `4` triggers).
- **Exposición accidental de errores en producción (`S6`):** algunos hostings tienen `display_errors=On` por defecto; se fijó `ini_set('display_errors', '0')` en `app/bootstrap.php` y se sanearon los `catch (Throwable)` de `api/auditoria.php` y `api/informe.php`.
- **Usuario `root` prohibido en despliegue (`S4`):** se preparó `scripts/configurar-usuario-app.php` para entorno local y la separación de dos usuarios no-root (`_app` y `_mcp`) en el hosting.
