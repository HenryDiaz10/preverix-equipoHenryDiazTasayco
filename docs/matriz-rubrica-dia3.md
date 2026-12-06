# Correspondencia con la rúbrica del Día 3

Revisión técnica, no nota otorgada por la docente. Fecha: 2026-12-06. La puntuación final también depende del video, la defensa, el plazo y la evaluación docente.

| Criterio y máximo | Evidencia disponible | Comprobación |
|---|---|---|
| Esquema e invariantes, 6 | schema.sql: nueve tablas; NOT NULL/FK de fuente; títulos separados; vínculo nullable; dos fechas; CHECK de siete/tres estados; versiones e inmutabilidad; DEMO y ausencia de contactos. | 47 comprobaciones SQL/dominio, revisión de esquema y pruebas negativas. INV-7 diferido al Día 4 conforme a consigna. |
| Semilla, 4 | seed.sql: 1 organización, 3 fuentes oficiales + 3 DEMO, 10 cargos, 8 personas, 8 vínculos, 25 series/26 versiones, 9 celdas, 1 expediente, 6 acciones pendientes. | Importación limpia y conteos en reporte. Todas las personas ficticias, cuatro cargos sin titular, dos vínculos sin cargo, dos títulos ingleses, tres familias/niveles y todos los estados. |
| Aplicación, 4 | P1–P4 contra MySQL; campos, cuatro filtros, etiquetas, originales/traducción, fuentes/fechas, historial y corrección. | 15 comprobaciones HTTP y recorrido real en navegador; creación/edición, registro/corrección y persistencia. |
| Pruebas en vivo, 4 | Comportamientos V1–V5 comprobados; SQL de prueba y guion preparados. | **Pendiente del estudiante: grabar las cinco pruebas en el video de máximo 3 minutos.** No se obtienen estos puntos solo por los reportes automatizados. |
| Repositorio y bitácora, 2 | README de instalación, ejemplo de configuración, configuración local ignorada, bitácora A–E y enmiendas/tareas. | Git check-ignore, revisión de archivos versionados e instalación limpia. Herramienta real de IA y diferencia frente al flujo VS Code/Antigravity declaradas, sin atribuciones falsas. |

## Puertas de entrega

- [x] Aplicación local y base instaladas; configuración real excluida.
- [x] Restricciones y mínimos comprobados en instalación limpia.
- [x] V1 en formulario, PHP/HTTP, SQL y phpMyAdmin.
- [x] V2–V5 revisadas técnicamente y visualmente.
- [x] README, bitácora A–E, estados de tareas y enmiendas.
- [x] Guion de tres minutos con valores y enlaces.
- [ ] Estudiante revisa y puede explicar los tres fragmentos de código.
- [ ] Grabar el video con voz y todos los resultados V1–V5.
- [ ] Verificar último commit de GitHub y acceso al enlace del video.
- [ ] Publicar un único video en Padlet dentro del plazo.
