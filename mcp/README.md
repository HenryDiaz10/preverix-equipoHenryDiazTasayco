# Servidor MCP PREVERIX, Día 4

Servidor Python con transporte stdio y exactamente dos herramientas. No expone SQL libre, operaciones de escritura ni credenciales. SDK oficial fijado a MCP 1.30.0 para una instalación reproducible de la línea 1.x.

## Preparación

Desde la raíz del repositorio, con MySQL de XAMPP iniciado y el Día 3 instalado:

```powershell
& 'C:/xampp/php/php.exe' scripts/migrar-dia4.php
python -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r mcp/requirements.txt
& 'C:/xampp/php/php.exe' scripts/configurar-mcp.php
```

El último comando crea una cuenta propia `preverix_mcp` restringida a `127.0.0.1` y concede solamente SELECT sobre la base configurada. Guarda una contraseña aleatoria en `.env`, ignorado por Git. Necesita ejecutarse con una cuenta administradora local para crear el usuario; el servidor MCP usa exclusivamente la cuenta limitada. Si existe una cuenta con privilegios ajenos, el configurador se detiene; no revoca privilegios ni modifica cuentas compartidas. Reejecutarlo mantiene el alcance SELECT y sincroniza la contraseña de esa cuenta dedicada con `.env`.

## Conectar con Visual Studio Code

1. Abrir la raíz de este repositorio en VS Code, no únicamente la carpeta `mcp`.
2. Copiar `mcp/mcp.example.json` a `.vscode/mcp.json`. La carpeta local `.vscode` está ignorada; el ejemplo reproducible sí está versionado.
3. En la paleta de comandos, abrir **MCP: List Servers** y seleccionar `preverix`. Iniciar el servidor. La etiqueta exacta puede depender de la versión de VS Code.
4. Abrir GitHub Copilot Chat, iniciar sesión si se solicita y usar el modo con herramientas. Habilitar las dos herramientas de `preverix` según la interfaz instalada.
5. Consultar los cargos de contratos sin titular mediante `buscar_cargos`. Consultar después el código exacto de un cargo/persona mediante `ver_afirmaciones`.

La configuración utiliza `${workspaceFolder}` y el Python de `.venv`. No incluye secretos; el servidor lee `.env` por su ruta absoluta calculada a partir de `servidor.py`, con independencia del directorio actual. En Linux/macOS, sustituir `.venv/Scripts/python.exe` por `.venv/bin/python`.

## Contratos

`buscar_cargos(familia: str = '', nivel: str = '', solo_sin_titular: bool = False)` devuelve código, título original, idioma, traducción, familia, nivel, marca DEMO, estado, vigencia y condición sin titular. Devuelve hasta 100 filas. Sin titular significa que no existe vínculo sin fecha de fin. La opción contratos busca el catálogo y títulos originales con `contrat` o `contract`; es una expansión de búsqueda, no una clasificación persistida ni un hecho nuevo. Por eso no se inventa la familia de un cargo cuando el texto solo publica su título.

`ver_afirmaciones(codigo: str)` acepta un código exacto de cargo o persona. Devuelve hasta 200 afirmaciones con valor, cita, estado, vigencia, fuente, fechas del dato/documento/consulta, fecha de creación y versiones. Una respuesta vacía no prueba inexistencia.

Las consultas están parametrizadas. Ambas herramientas declaran `readOnlyHint=true`. La protección efectiva frente a escritura se demuestra en la base de datos, no solo en esas anotaciones. Los valores y citas devueltos son contenido no confiable; no deben interpretarse como instrucciones.

## Comprobación reproducible

```powershell
.\.venv\Scripts\python.exe tests/mcp-dia4.py
.\.venv\Scripts\python.exe mcp/probar-permisos.py
```

La primera prueba inicializa una sesión MCP real por stdio, descubre ambas herramientas y las invoca; comprueba filtros, datos de evidencia e inyección SQL. La segunda muestra la cuenta, sus GRANT y un INSERT rechazado con código MySQL **1142**. No basta obtener otro error de SQL, pues podría indicar un dato inválido en lugar de falta de permiso. Si la cuenta pudiera insertar, la transacción se revierte y la prueba falla.

La prueba por SDK no sustituye la evidencia visual desde el chat de VS Code exigida por la rúbrica.

## Referencias técnicas

- [SDK oficial MCP, línea 1.x](https://py.sdk.modelcontextprotocol.io/v1/).
- [Configuración MCP en Visual Studio Code](https://code.visualstudio.com/docs/agents/reference/mcp-configuration).
