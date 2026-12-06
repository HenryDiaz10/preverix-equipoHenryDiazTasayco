-- Consultas de lectura: ejecutar después de una importación limpia.
SELECT 'organizacion' entidad,COUNT(*) cantidad FROM organizacion
UNION ALL SELECT 'fuente',COUNT(*) FROM fuente
UNION ALL SELECT 'cargo',COUNT(*) FROM cargo
UNION ALL SELECT 'persona',COUNT(*) FROM persona
UNION ALL SELECT 'vinculo',COUNT(*) FROM vinculo
UNION ALL SELECT 'afirmacion (versiones)',COUNT(*) FROM afirmacion
UNION ALL SELECT 'celda_matriz',COUNT(*) FROM celda_matriz
UNION ALL SELECT 'expediente',COUNT(*) FROM expediente
UNION ALL SELECT 'accion',COUNT(*) FROM accion;
SELECT estado_evidencia,COUNT(*) cantidad FROM afirmacion GROUP BY estado_evidencia;
SELECT vigencia,COUNT(*) cantidad FROM afirmacion GROUP BY vigencia;
SELECT COUNT(DISTINCT serie_id) afirmaciones_distintas FROM afirmacion;
SELECT es_demo,COUNT(*) cantidad FROM fuente GROUP BY es_demo;
SELECT c.codigo,c.titulo_original FROM cargo c LEFT JOIN vinculo v ON v.cargo_id=c.id WHERE v.id IS NULL;
SELECT p.codigo,p.nombre FROM persona p JOIN vinculo v ON v.persona_id=p.id WHERE v.cargo_id IS NULL;
SELECT codigo,prioridad FROM celda_matriz WHERE expediente_id=1 ORDER BY codigo;
SELECT serie_id,version,valor,es_historico FROM afirmacion WHERE serie_id='SERIE-11' ORDER BY version;
