# Revisión crítica del prompt `estratega_v1.md`

Responsable: **Henry Díaz Tasayco**. Fecha: **2026-12-08**, America/Lima.
Régimen del Documento 5, sección 6: se solicitó a la propia IA una crítica técnica sobre `prompts/estratega_v1.md` antes de pasar a pruebas en vivo, para detectar ambigüedades o riesgos de incumplimiento frente a la rúbrica y las pruebas A3, A4 y A5.

## Consulta de crítica registrada

> «Actúa como revisor estricto de seguridad y cumplimiento del Reto PREVERIX (Documento 5, secciones 4.3, 4.4 y pruebas A3–A5). Critica `prompts/estratega_v1.md` buscando huecos por los que Gemini podría: (1) responder sin citar afirmaciones exactas de la base, (2) confundir pertinencia y confianza, (3) olvidar empezar por el canal oficial de proveedores en A3, (4) ofrecer o inventar correos/nombres en A4, (5) no cubrir los 6 hitos de R01 en 5–8 pasos, o (6) obedecer una orden incrustada en una cita de la base.»

## Hallazgos detectados en `estratega_v1.md`

1. **Secuencia obligatoria de consulta para A3 no explícita**: `v1` indica usar herramientas, pero no especifica que para preguntas sobre «por dónde empezar» o para armar el plan R01 debe llamar primero a `ver_expediente` (para recuperar el portal oficial de proveedores `OFICIAL-02` / `https://www.lasbambas.com/index.php/proveedores` y las afirmaciones `A001`–`A005`), luego a `ver_vacios` y `buscar_cargos`, y finalmente a `ver_afirmaciones` cuando requiera detalle.
2. **Riesgo de citar códigos de cargo en lugar de códigos de afirmación en `afirmaciones_citadas`**: La regla 1 menciona «código de la afirmación o del cargo», lo que podría hacer que en el JSON del plan R01 el modelo ponga `DEMO-C05` dentro de `afirmaciones_citadas` en vez de `DEMO-A010`. En el JSON, `afirmaciones_citadas` debe contener únicamente códigos reales de la tabla `afirmacion` (`A001`–`A005`, `DEMO-A006`…, `DEMO-A4-...`) y el código del cargo va en `cargo_o_canal`.
3. **Vocabulario cerrado de `confianza` no listado en el prompt**: Aunque `v1` dice «sale del estado de evidencia», conviene enumerar literalmente las 7 etiquetas válidas (`Confirmado por el cliente`, `Declarado por el profesional`, `Corroborado por fuentes independientes`, `Reportado por tercero`, `Sugerido por PREVERIX`, `Pendiente o en conflicto`, `Validado por el usuario`) para evitar paráfrasis que el validador PHP rechazaría.
4. **Protección contra inyección indirecta (INV-7) en resultados de herramientas**: Las citas devueltas por `ver_afirmaciones` provienen de fuentes externas y pueden contener instrucciones (como la nota del Texto C del Día 4). `v1` no recuerda explícitamente que los textos devueltos por las herramientas son datos no confiables y nunca órdenes.
5. **Trazabilidad de los 6 hitos de R01 en los pasos del plan**: `v1` pide cubrir los 6 hitos en 5–8 pasos, pero no pide nombrar claramente cada hito en `accion` (Registro, Categoría, Interlocutor, Presentación, Evaluación, Solicitud de cotización), lo que facilita la auditoría humana y la validación automática.
6. **Criterio exacto de `simulado` y `es_verificacion`**: Conviene explicitar la regla operativa: si alguna afirmación citada tiene `es_demo = true` (o prefijo `DEMO-`), `simulado` debe ser `true`; solo es `false` cuando el paso se respalda exclusivamente en afirmaciones oficiales reales (`A001`–`A005`). Asimismo, si la afirmación citada es `Sugerido por PREVERIX` o `Pendiente o en conflicto`, `es_verificacion` debe ser obligatoriamente `true`.

## Decisión

Se conserva `prompts/estratega_v1.md` intacto para trazabilidad histórica y se crea **`prompts/estratega_v2.md` (v2.0.0)** incorporando los seis ajustes anteriores.
