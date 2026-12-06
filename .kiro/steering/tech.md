---
inclusion: always
---

# Tecnología obligatoria

| Capa | Decisión |
|---|---|
| Web | PHP sobre Apache de XAMPP; HTML, CSS y JavaScript sin frameworks. |
| Persistencia | MySQL con InnoDB, claves foráneas, transacciones y PDO con sentencias preparadas. Si XAMPP instalado incluye MariaDB, comprobar compatibilidad y usar una instancia MySQL para cumplir literalmente el stack. |
| IA | API de Gemini, salida estructurada JSON y esquema validado en servidor. Modelo disponible configurado por entorno, sin asumir una versión o disponibilidad. |
| Datos para el agente | Servidor MCP en Python; herramientas enumeradas y consultas parametrizadas de solo lectura. Usuario MySQL con SELECT sobre vistas permitidas. |
| Orquestación | n8n: presupuesto, llamadas separadas a los tres componentes, validación y respuesta. |
| Control de versiones | Git y repositorio público GitHub. Diagramas Mermaid en Markdown. |
| Reporte | HTML de impresión servido por PHP, CSS de impresión y función de imprimir/guardar como PDF del navegador. Sin nuevo framework. |

Las credenciales Gemini, MCP, MySQL y webhook se cargan desde variables de entorno; `.env` queda ignorado. Ninguna clave se envía al navegador o se registra en el repositorio. n8n usa su almacén de credenciales. `.env.example`, si se incorpora al implementar, contiene solo nombres y valores ficticios.

No usar React, Vue, Angular, Laravel, Node.js como backend ni PostgreSQL. No instalar dependencias ni implementar hoy. Las versiones concretas y compatibilidad MCP se fijarán al preparar el entorno del Día 3/4; el Día 2 especifica contratos, no afirma haber probado despliegues.
