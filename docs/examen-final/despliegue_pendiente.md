# Actualización pendiente de AlwaysData — EXF-0061

El paquete local está preparado; estas acciones externas aún no se realizaron. No usar el SQL de semilla para actualizar la base pública: el sitio observado tiene datos y su base es diferente de XAMPP.

1. Con autorización del estudiante, publicar el commit del examen en el repositorio original y el tag `examen-final`. Revisar si GitHub tiene cambios nuevos antes de cualquier push; no usar force push.
2. En AlwaysData, respaldar la base y comprobar su nombre real. Las cuentas documentadas son `henryd10_app` y `henryd10_mcp`, pero sus permisos no están verificados hoy. Comprobar SHOW GRANTS en su sesión correspondiente. No copiar el config local ni `.env` de XAMPP al hosting.
3. Un administrador de la base debe revisar [migracion_hosting.sql](migracion_hosting.sql). Primero comprobar columnas; ejecutar únicamente los ALTER de columnas ausentes. La cuenta mínima de la app no debe adquirir permiso ALTER para hacer esta actualización.
4. Actualizar el código del repositorio del hosting al commit autorizado conservando sus archivos de configuración privados. Incluir `app/examen/` y `docs/examen-final/fuente_EXF-0061.txt`: P4 lee ese texto fijo fuera de la raíz pública.
5. Abrir `https://henryd10.alwaysdata.net/?page=afirmacion&examen=0061`, revisar la fuente y los tratamientos y registrar O1–O4. El código valida y etiqueta el escenario DEMO; no contacta personas. La fuente toma la fecha de consulta del servidor (America/Lima).
6. Comprobar en P2/P3 la vacante, original/traducción, sugerencia y vínculo histórico. Verificar desde incógnito que se ve la fuente y fecha, sin depender de sesiones autenticadas.
7. Guardar los resultados reales del hosting, completar P4/acta y revisar que las respuestas coincidan con la grabación. Si se modifican las respuestas después del primer commit, crear el cierre definitivo antes de publicar y revisar qué commit identifica el tag; no sobrescribir un tag ya publicado sin coordinarlo.

La grabación y la publicación de Padlet son del estudiante. No se sustituye su voz ni se afirma una publicación que no se realizó. No es necesario cambiar contraseñas existentes para comprobar permisos.
