---
inclusion: always
---

# Estructura y convenciones

## Entrega del Día 2

Solo README, `.gitignore`, cuatro archivos en `.kiro/steering`, tres en `.kiro/specs/preverix-pmv`, `docs/D0.pdf`, `docs/validacion.md` y dos ADR en `docs/adr`. No crear aplicación funcional ni marcar tareas ejecutadas hoy.

## Organización prevista para implementación posterior

```text
public/                 entrada PHP, CSS, JavaScript y vista de impresión
src/controllers/        solicitudes HTTP y validación de entrada
src/services/           reglas, versiones, hitos y control de ejecución
src/repositories/       PDO y transacciones
src/validators/         contratos JSON y política de datos
config/                 carga de variables de entorno
database/migrations/    tablas, restricciones, índices y vistas
database/seeds/         matriz D0 y muestras DEMO, nunca hechos inventados
mcp/                    servidor Python, herramientas SELECT y esquemas
n8n/                    definición de flujos sin credenciales
tests/                  pruebas de aceptación y seguridad del caso
```

Estas son carpetas de diseño, no archivos exigidos en la entrega de hoy. `uploads/`, `exports/` y `logs/` se mantienen fuera de `public/` y de Git.

## Nombres estables

- Tablas y campos en español, singular y `snake_case`, sin tildes: `afirmacion`, `fecha_consulta`.
- Clave primaria `id`; foráneas `<entidad>_id`. Fechas `DATE`; instantes en UTC, presentación America/Lima.
- Clases PHP `PascalCase`, métodos y variables `camelCase`; módulos Python `snake_case`. Archivos `.md` con los nombres de la consigna.
- Requisitos `R-01` en adelante; criterios `R-01.CA1`; componentes C1-C6; invariantes INV-1 a INV-8; tareas T-01 en adelante; pantallas P-01 en adelante; controles de diseño D-01 en adelante.
- Los E1-E8 del D0 se preservan como origen y se mapean uno a uno a R-01-R-08, sin cambiar sus obligaciones.
- Mermaid va en bloques `mermaid` dentro de `design.md`; JSON válido en bloques `json`. Anclas explícitas permiten comprobar trazabilidad.
