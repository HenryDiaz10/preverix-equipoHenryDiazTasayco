-- Ejecutar en phpMyAdmin, con preverix_dia3 seleccionada.
-- Resultado esperado: #1048 Column 'fuente_id' cannot be null.
-- Los demás campos son válidos. No debe crearse ninguna fila.
INSERT INTO afirmacion
 (codigo,cargo_id,atributo,valor,fuente_id,texto_literal,localizador,
  estado_evidencia,vigencia,serie_id,version,es_historico,es_demo,motivo_version)
VALUES
 ('DEMO-PRUEBA-V1',1,'observacion','Supply Chain Manager',NULL,
  'Supply Chain Manager','Listado sintético del escenario',
  'Confirmado por el cliente','vigencia pendiente','DEMO-PRUEBA-V1',1,0,1,
  'Prueba negativa V1: no debe guardarse');
