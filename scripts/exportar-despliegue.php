<?php
declare(strict_types=1);
/**
 * Genera `database/despliegue-demo.sql`: un archivo SQL único y autocontenido
 * con el esquema completo (Días 3, 4 y 5) y la semilla DEMO limpia para importar
 * en un solo paso desde phpMyAdmin en hosting compartido (sin CREATE DATABASE ni DEFINER=root).
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$root = dirname(__DIR__);
$schema = (string)file_get_contents($root . '/database/schema.sql');
$seed = (string)file_get_contents($root . '/database/seed.sql');
$dia4 = (string)file_get_contents($root . '/database/dia4.sql');
$dia5 = (string)file_get_contents($root . '/database/dia5.sql');

// Separar tablas base y triggers de schema.sql para ensamblar columnas D4/D5 antes de los triggers.
$parts = explode('DELIMITER $$', $schema, 2);
$baseTables = trim($parts[0]);

// Ajustes DDL del Día 4 aplicados sobre las tablas base (compatible con MySQL 8 / MariaDB 10.4+ sin ALTER sobre triggers).
$ddlExt = <<<'SQL'

-- Extensiones de columnas del Día 4 (equivalente a scripts/migrar-dia4.php)
ALTER TABLE fuente ADD COLUMN tipo_fuente ENUM('oficial_cliente','declaracion_profesional','tercero') NOT NULL DEFAULT 'tercero';
ALTER TABLE organizacion ADD COLUMN es_demo BOOLEAN NOT NULL DEFAULT 0;
ALTER TABLE organizacion ADD COLUMN codigo VARCHAR(40) NULL UNIQUE;
ALTER TABLE cargo ADD COLUMN estado_evidencia VARCHAR(60) NULL;
ALTER TABLE cargo ADD COLUMN vigencia VARCHAR(30) NULL;
ALTER TABLE cargo MODIFY familia VARCHAR(80) NOT NULL, MODIFY nivel VARCHAR(50) NOT NULL;
ALTER TABLE afirmacion ADD COLUMN idioma_original ENUM('es','en') NULL;
ALTER TABLE afirmacion ADD COLUMN traduccion_es VARCHAR(4000) NULL;

SQL;

// En el SQL unificado de despliegue, actualizamos directamente los dos CHECK en las tablas persona y afirmacion
// para aceptar DEMO ... y los atributos del Día 4 sin necesidad de descubrir nombres dinámicos de CHECK en hosting.
$baseTables = str_replace(
    "CHECK (nombre LIKE 'Persona Ejemplo %')",
    "CHECK (nombre LIKE 'Persona Ejemplo %' OR BINARY nombre LIKE 'DEMO %')",
    $baseTables
);
$baseTables = str_replace(
    "CHECK (atributo IN ('razon_social','nombre_comercial','dominio_oficial','alias_es','alias_en','titulo_original','nombre','especialidad','observacion'))",
    "CHECK (atributo IN ('razon_social','nombre_comercial','dominio_oficial','alias_es','alias_en','titulo_original','nombre','especialidad','observacion','titulo','familia','nivel','sede','funcion','vinculo','canal','experiencia'))",
    $baseTables
);

$dia4Clean = trim($dia4) . "\nALTER TABLE extraccion ADD COLUMN origen_respuesta ENUM('api','cache') NOT NULL DEFAULT 'api';\n";

$ddlD5Accion = <<<'SQL'

-- Extensiones de columnas del Día 5 en accion (equivalente a scripts/migrar-dia5.php)
ALTER TABLE accion
 ADD COLUMN plan_r01_id INT NULL,
 ADD COLUMN cargo_o_canal VARCHAR(200) NULL,
 ADD COLUMN pertinencia VARCHAR(20) NULL,
 ADD COLUMN confianza VARCHAR(80) NULL,
 ADD COLUMN afirmaciones_citadas VARCHAR(500) NULL,
 ADD COLUMN es_verificacion BOOLEAN NOT NULL DEFAULT 0,
 ADD COLUMN es_simulado BOOLEAN NOT NULL DEFAULT 0,
 ADD COLUMN detalle TEXT NULL,
 ADD CONSTRAINT fk_accion_plan_r01 FOREIGN KEY (plan_r01_id) REFERENCES plan_r01(id);

-- Clasificar las tres fuentes oficiales iniciales tras importar semilla
UPDATE fuente SET tipo_fuente = 'oficial_cliente' WHERE es_demo = 0 AND es_oficial_validada = 1;

SQL;

// Triggers actualizados (versión D4/D5, sin DEFINER para compatibilidad con usuarios no-root de hosting).
$triggers = isset($parts[1]) ? 'DELIMITER $$' . $parts[1] : '';
$triggers = str_replace(
    'IF NEW.cargo_id IS NOT NULL THEN',
    "IF NEW.organizacion_id IS NOT NULL THEN SELECT es_demo INTO sujeto_demo FROM organizacion WHERE id=NEW.organizacion_id; END IF;\n IF NEW.cargo_id IS NOT NULL THEN",
    $triggers
);
$triggers = str_replace(
    'IF NOT(BINARY NEW.codigo',
    'IF NOT(BINARY NEW.idioma_original <=> BINARY OLD.idioma_original) OR NOT(BINARY NEW.traduccion_es <=> BINARY OLD.traduccion_es) OR NOT(BINARY NEW.codigo',
    $triggers
);

// Exportar también las tablas de demostración sin secretos: en hosting se parte de la semilla limpia del Día 3
// tal como indica la sección 7 del Documento 6 («con la base de datos DEMO del Día 3»).
$fullSql = "-- PREVERIX v1.0 · Script único de despliegue para hosting PHP/MySQL (sin CREATE DATABASE ni root)\n"
    . "-- Selecciona previamente tu base vacía en phpMyAdmin e importa este archivo.\n\n"
    . $baseTables . "\n"
    . $ddlExt . "\n"
    . trim($dia4Clean) . "\n\n"
    . trim($dia5) . "\n\n"
    . trim($seed) . "\n"
    . $ddlD5Accion . "\n"
    . "-- Nota: en hostings gratuitos donde el usuario MySQL no tenga privilegio TRIGGER,\n"
    . "-- las tablas y datos anteriores ya quedan 100% operativos y PHP aplica las mismas validaciones.\n"
    . $triggers . "\n";

$outPath = $root . '/database/despliegue-demo.sql';
file_put_contents($outPath, $fullSql);
echo "Generado database/despliegue-demo.sql (" . strlen($fullSql) . " bytes).\n";
