# Presentación visual del núcleo PREVERIX

Actualización del 2026-12-06. La presentación se mantiene dentro de D-11 de design.md y del perfil de cuatro pantallas del Día 3. No modifica entidades, contratos, requisitos ni mecanismos de los invariantes.

## Criterios visuales

- Paleta azul profundo para navegación, esmeralda para acciones, fondos claros y bordes suaves. Confirmaciones verdes, inferencias violetas con borde discontinuo y simulaciones ámbar, siempre acompañadas por texto.
- Tipografía del sistema: Segoe UI Variable Text/Aptos/Segoe UI para lectura y Bahnschrift/Segoe UI Variable Display para títulos, con alternativas locales. No se descargan ni redistribuyen fuentes y no se depende de un proveedor externo.
- Iconos SVG propios de interfaz, acompañados por etiquetas; los SVG decorativos se excluyen del nombre accesible con aria-hidden.
- Indicadores con valores reales de la base. La animación no cuenta cifras artificiales ni cambia los estados.
- Tarjetas, fuentes, citas y fechas diferenciadas visualmente. Historial y original/traducción permanecen separados y consultables.
- Formularios con foco visible, secciones de registro/respaldo y calidad de evidencia. La fuente ausente conserva el rechazo nativo y añade señal visual de error.
- En escritorio se conserva la navegación lateral. En móvil, los cuatro accesos se presentan en una barra inferior; el contenido reserva espacio para esa barra. Las tablas anchas se desplazan dentro de su contenedor.
- Hovers breves en botones, navegación, enlaces y filas. Entradas de hasta 380 ms; sin efectos permanentes. prefers-reduced-motion desactiva animaciones y transiciones.
- Enlace para saltar al contenido, sección activa identificada con aria-current, controles nativos y estilos de impresión con etiquetas conservadas.

Tecnología: PHP, HTML, CSS y JavaScript propios, sin frameworks, dependencias nuevas, CDN, fuentes remotas ni cambios a la configuración de seguridad.

## Comprobaciones realizadas

| Comprobación | Resultado |
|---|---|
| P1 en escritorio | Ficha, campos, decisiones del D0, contexto, matriz e hitos conservados. |
| P2 en escritorio y móvil | Filtros operativos; seis vacíos visibles; estados, Simulado e inferencias conservados. |
| P3 en escritorio | Original inglés, traducción, fuente, cita, fechas, versión e historial visibles. |
| P4 en escritorio y móvil | Fuente seleccionada muestra su fragmento; fuente vacía bloquea el envío y muestra el mensaje nativo y el estilo de error. No se guardaron datos durante esta prueba visual. |
| Anchos 390, 1024 y 1440 px | Sin desbordamiento horizontal de la página; el directorio usa desplazamiento interno cuando corresponde. |
| Movimiento reducido | Regla de prefers-reduced-motion presente en la hoja cargada por el navegador. |
| PHP | Sintaxis válida de index.php. |
| HTTP | Las 15 comprobaciones existentes pasan, incluidos rechazos de fuente ausente, CSRF y país obligatorio. |

Se conservan las rutas, acciones y pruebas V1–V5 del núcleo del Día 3.

## Identidad visual del cliente

Se incorpora `app/public/assets/images/las-bambas.png`, preparado a partir de la imagen proporcionada por el usuario, con recorte de márgenes y canal alfa transparente. Se usa en el encabezado del caso, la tarjeta de organización de P1 y el detalle de la organización de P3. Conserva texto alternativo y proporción natural; se adapta a móvil sin fondos artificiales.

El logo identifica a la organización objeto del caso. La razón social, alias, campos del formulario, valores de afirmaciones y citas se conservan como texto y mantienen su respaldo; la imagen no sustituye evidencia ni se presenta como prueba de una relación comercial.
