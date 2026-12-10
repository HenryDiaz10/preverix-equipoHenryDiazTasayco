-- EXF-0061. Ejecutar UNA VEZ por un administrador, en la base existente del hosting.
-- Antes, comprobar con SHOW COLUMNS que las columnas aún no existen.
-- No contiene DROP, DELETE, TRUNCATE, credenciales ni importación de semilla.
SELECT DATABASE() AS base_seleccionada;
SHOW COLUMNS FROM cargo LIKE 'es_vacante';
SHOW COLUMNS FROM vinculo LIKE 'fin_anio';

ALTER TABLE cargo
 ADD COLUMN es_vacante BOOLEAN NOT NULL DEFAULT FALSE
 CHECK (es_vacante IN (0,1));

ALTER TABLE vinculo
 ADD COLUMN fin_anio SMALLINT NULL
 CHECK (fin_anio IS NULL OR fin_anio BETWEEN 1900 AND 2100);
