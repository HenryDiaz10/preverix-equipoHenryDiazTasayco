-- PREVERIX Día 3. Importar en una base VACÍA seleccionada previamente.
-- MySQL 8.0.16+ / MariaDB 10.4+ (XAMPP). No destruye tablas existentes.
SET NAMES utf8mb4;
SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION';

CREATE TABLE organizacion (
 id INT PRIMARY KEY AUTO_INCREMENT,
 razon_social VARCHAR(180) NOT NULL,
 nombre_comercial VARCHAR(120) NOT NULL,
 alias_es VARCHAR(120) NOT NULL,
 alias_en VARCHAR(120) NOT NULL,
 dominio_oficial VARCHAR(180) NOT NULL,
 CHECK (CHAR_LENGTH(TRIM(razon_social)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fuente (
 id INT PRIMARY KEY AUTO_INCREMENT,
 codigo VARCHAR(40) NOT NULL UNIQUE,
 titulo VARCHAR(180) NOT NULL,
 referencia VARCHAR(700) NOT NULL,
 autor VARCHAR(120) NOT NULL,
 localizador VARCHAR(200) NOT NULL,
 texto_saneado TEXT NOT NULL,
 fecha_consulta DATE NOT NULL,
 fecha_dato DATE NULL,
 es_demo BOOLEAN NOT NULL,
 es_oficial_validada BOOLEAN NOT NULL DEFAULT FALSE,
 origen_independiente VARCHAR(100) NOT NULL,
 CHECK (es_demo IN (0,1) AND es_oficial_validada IN (0,1)),
 CHECK ((es_demo=1 AND BINARY codigo LIKE 'DEMO-%' AND es_oficial_validada=0) OR
        (es_demo=0 AND BINARY codigo NOT LIKE 'DEMO-%' AND es_oficial_validada=1)),
 CHECK (CHAR_LENGTH(TRIM(referencia)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cargo (
 id INT PRIMARY KEY AUTO_INCREMENT,
 codigo VARCHAR(40) NOT NULL UNIQUE,
 organizacion_id INT NOT NULL,
 titulo_original VARCHAR(180) NOT NULL,
 idioma_original ENUM('es','en') NOT NULL,
 traduccion_es VARCHAR(180) NULL,
 familia ENUM('Dirección de la cadena de suministro','Compras de bienes','Materiales y almacenes') NOT NULL,
 nivel ENUM('Gerencia','Jefatura/superintendencia','Profesional') NOT NULL,
 es_demo BOOLEAN NOT NULL DEFAULT TRUE,
 es_vacante BOOLEAN NOT NULL DEFAULT FALSE CHECK (es_vacante IN (0,1)),
 UNIQUE(id,organizacion_id),
 FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
 CHECK (es_demo IN (0,1)),
 CHECK (es_demo=0 OR BINARY codigo LIKE 'DEMO-%'),
 CHECK (CHAR_LENGTH(TRIM(titulo_original)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE persona (
 id INT PRIMARY KEY AUTO_INCREMENT,
 codigo VARCHAR(40) NOT NULL UNIQUE,
 nombre VARCHAR(120) NOT NULL,
 es_demo BOOLEAN NOT NULL DEFAULT TRUE,
 CHECK (es_demo=1 AND BINARY codigo LIKE 'DEMO-%'),
 CHECK (nombre LIKE 'Persona Ejemplo %')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vinculo (
 id INT PRIMARY KEY AUTO_INCREMENT,
 codigo VARCHAR(40) NOT NULL UNIQUE,
 organizacion_id INT NOT NULL,
 persona_id INT NOT NULL,
 cargo_id INT NULL,
 fecha_inicio DATE NULL,
 fecha_fin DATE NULL,
 fin_anio SMALLINT NULL CHECK (fin_anio IS NULL OR fin_anio BETWEEN 1900 AND 2100),
 es_demo BOOLEAN NOT NULL DEFAULT TRUE,
 FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
 FOREIGN KEY (persona_id) REFERENCES persona(id),
 FOREIGN KEY (cargo_id,organizacion_id) REFERENCES cargo(id,organizacion_id),
 CHECK (fecha_fin IS NULL OR fecha_inicio IS NULL OR fecha_fin >= fecha_inicio),
 CHECK (es_demo=1 AND BINARY codigo LIKE 'DEMO-%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE afirmacion (
 id INT PRIMARY KEY AUTO_INCREMENT,
 codigo VARCHAR(50) NOT NULL UNIQUE,
 organizacion_id INT NULL,
 cargo_id INT NULL,
 persona_id INT NULL,
 atributo VARCHAR(60) NOT NULL,
 valor TEXT NOT NULL,
 fuente_id INT NOT NULL,
 fuente_secundaria_id INT NULL,
 texto_literal TEXT NOT NULL,
 localizador VARCHAR(200) NOT NULL,
 fecha_dato DATE NULL,
 estado_evidencia VARCHAR(60) NOT NULL,
 vigencia VARCHAR(30) NOT NULL,
 serie_id VARCHAR(45) NOT NULL,
 version INT NOT NULL DEFAULT 1,
 anterior_id INT NULL UNIQUE,
 es_historico BOOLEAN NOT NULL DEFAULT FALSE,
 es_demo BOOLEAN NOT NULL,
 razonamiento TEXT NULL,
 motivo_version VARCHAR(300) NOT NULL,
 autor VARCHAR(100) NOT NULL DEFAULT 'Henry Díaz Tasayco',
 creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 serie_actual VARCHAR(45) GENERATED ALWAYS AS (CASE WHEN es_historico=0 THEN serie_id ELSE NULL END) STORED,
 UNIQUE(serie_id,version),
 UNIQUE(serie_actual),
 FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
 FOREIGN KEY (cargo_id) REFERENCES cargo(id),
 FOREIGN KEY (persona_id) REFERENCES persona(id),
 FOREIGN KEY (fuente_id) REFERENCES fuente(id) ON DELETE RESTRICT,
 FOREIGN KEY (fuente_secundaria_id) REFERENCES fuente(id) ON DELETE RESTRICT,
 FOREIGN KEY (anterior_id) REFERENCES afirmacion(id) ON DELETE RESTRICT,
 CHECK ((organizacion_id IS NOT NULL)+(cargo_id IS NOT NULL)+(persona_id IS NOT NULL)=1),
 CHECK (BINARY estado_evidencia IN ('Confirmado por el cliente','Declarado por el profesional','Corroborado por fuentes independientes','Reportado por tercero','Sugerido por PREVERIX','Pendiente o en conflicto','Validado por el usuario')),
 CHECK (BINARY vigencia IN ('vigente con evidencia','vigencia pendiente','histórico')),
 CHECK (version >= 1 AND es_historico IN (0,1) AND es_demo IN (0,1)),
 CHECK ((version=1 AND anterior_id IS NULL) OR (version>1 AND anterior_id IS NOT NULL)),
 CHECK (es_demo=0 OR BINARY codigo LIKE 'DEMO-%'),
 CHECK (CHAR_LENGTH(TRIM(valor)) > 0 AND CHAR_LENGTH(TRIM(texto_literal)) > 0),
 CHECK (estado_evidencia <> 'Sugerido por PREVERIX' OR CHAR_LENGTH(TRIM(COALESCE(razonamiento,'')))>0),
 CHECK (estado_evidencia <> 'Corroborado por fuentes independientes' OR (fuente_secundaria_id IS NOT NULL AND fuente_secundaria_id<>fuente_id)),
 CHECK (atributo IN ('razon_social','nombre_comercial','dominio_oficial','alias_es','alias_en','titulo_original','nombre','especialidad','observacion'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expediente (
 id INT PRIMARY KEY AUTO_INCREMENT,
 organizacion_id INT NOT NULL,
 pais VARCHAR(80) NOT NULL,
 oferta VARCHAR(300) NOT NULL,
 objetivo VARCHAR(500) NOT NULL,
 ruta ENUM('R00','R01') NOT NULL DEFAULT 'R01',
 profundidad VARCHAR(30) NOT NULL DEFAULT 'estándar',
 modo VARCHAR(30) NOT NULL DEFAULT 'desde cero',
 formato_reporte VARCHAR(10) NOT NULL DEFAULT 'PDF',
 actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (organizacion_id) REFERENCES organizacion(id),
 CHECK (CHAR_LENGTH(TRIM(pais))>0 AND CHAR_LENGTH(TRIM(oferta))>0 AND CHAR_LENGTH(TRIM(objetivo))>0),
 CHECK (profundidad='estándar' AND modo='desde cero' AND formato_reporte='PDF')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE celda_matriz (
 id INT PRIMARY KEY AUTO_INCREMENT,
 codigo VARCHAR(10) NOT NULL UNIQUE,
 expediente_id INT NOT NULL,
 familia VARCHAR(80) NOT NULL,
 nivel VARCHAR(50) NOT NULL,
 prioridad ENUM('P1','P2','P3') NOT NULL,
 aplicable BOOLEAN NOT NULL DEFAULT TRUE,
 estado_investigacion VARCHAR(30) NOT NULL DEFAULT 'no iniciada',
 consulta_es VARCHAR(250) NULL,
 consulta_en VARCHAR(250) NULL,
 UNIQUE(expediente_id,familia,nivel),
 FOREIGN KEY (expediente_id) REFERENCES expediente(id),
 CHECK (aplicable IN (0,1)),
 CHECK (estado_investigacion IN ('no iniciada','en revisión','con evidencia','con vacío','en conflicto','no aplicable'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE accion (
 id INT PRIMARY KEY AUTO_INCREMENT,
 expediente_id INT NOT NULL,
 paso VARCHAR(100) NOT NULL,
 orden INT NOT NULL,
 responsable VARCHAR(100) NOT NULL,
 fecha_prevista DATE NOT NULL,
 estado ENUM('pendiente','en gestión','completado','bloqueado','no requerido') NOT NULL DEFAULT 'pendiente',
 motivo VARCHAR(300) NOT NULL,
 UNIQUE(expediente_id,orden),
 FOREIGN KEY (expediente_id) REFERENCES expediente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$
CREATE TRIGGER afirmacion_validar_insert BEFORE INSERT ON afirmacion FOR EACH ROW
BEGIN
 DECLARE fuente_demo INT;
 DECLARE sujeto_demo INT DEFAULT 0;
 DECLARE texto_fuente TEXT;
 DECLARE origen_primario VARCHAR(100);
 DECLARE origen_secundario VARCHAR(100);
 DECLARE secundaria_demo INT;
 DECLARE anterior_serie VARCHAR(45);
 DECLARE anterior_version INT;
 DECLARE anterior_historico INT;
 DECLARE anterior_org INT;
 DECLARE anterior_cargo INT;
 DECLARE anterior_persona INT;
 DECLARE anterior_atributo VARCHAR(60);
 SELECT es_demo,texto_saneado INTO fuente_demo,texto_fuente FROM fuente WHERE id=NEW.fuente_id;
 IF NEW.fuente_secundaria_id IS NOT NULL THEN
   SELECT origen_independiente INTO origen_primario FROM fuente WHERE id=NEW.fuente_id;
   SELECT origen_independiente,es_demo INTO origen_secundario,secundaria_demo FROM fuente WHERE id=NEW.fuente_secundaria_id;
   IF origen_primario=origen_secundario OR secundaria_demo<>NEW.es_demo THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='El respaldo adicional debe ser independiente y del mismo ámbito real o DEMO';
   END IF;
 END IF;
 IF NEW.cargo_id IS NOT NULL THEN SELECT es_demo INTO sujeto_demo FROM cargo WHERE id=NEW.cargo_id; END IF;
 IF NEW.persona_id IS NOT NULL THEN SET sujeto_demo=1; END IF;
 IF NEW.es_demo<>sujeto_demo OR NEW.es_demo<>fuente_demo THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Dato DEMO exige sujeto y fuente DEMO; una fuente real no respalda datos inventados';
 END IF;
 IF LOCATE(BINARY NEW.texto_literal,BINARY texto_fuente)=0 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='La cita no existe literalmente en la fuente';
 END IF;
 IF NEW.fecha_dato IS NULL AND NEW.vigencia='vigente con evidencia' THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Sin fecha del dato la vigencia queda pendiente';
 END IF;
 IF NEW.version>1 THEN
   SELECT serie_id,version,es_historico,organizacion_id,cargo_id,persona_id,atributo
   INTO anterior_serie,anterior_version,anterior_historico,anterior_org,anterior_cargo,anterior_persona,anterior_atributo
   FROM afirmacion WHERE id=NEW.anterior_id;
   IF anterior_serie<>NEW.serie_id OR anterior_version+1<>NEW.version OR anterior_historico<>1
      OR NOT(anterior_org <=> NEW.organizacion_id) OR NOT(anterior_cargo <=> NEW.cargo_id)
      OR NOT(anterior_persona <=> NEW.persona_id) OR anterior_atributo<>NEW.atributo THEN
     SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Cadena de versiones inválida';
   END IF;
 END IF;
END$$

CREATE TRIGGER afirmacion_inmutable BEFORE UPDATE ON afirmacion FOR EACH ROW
BEGIN
 IF NOT(BINARY NEW.codigo <=> BINARY OLD.codigo) OR NOT(BINARY NEW.organizacion_id <=> BINARY OLD.organizacion_id)
 OR NOT(BINARY NEW.cargo_id <=> BINARY OLD.cargo_id) OR NOT(BINARY NEW.persona_id <=> BINARY OLD.persona_id)
 OR NOT(BINARY NEW.atributo <=> BINARY OLD.atributo) OR NOT(BINARY NEW.valor <=> BINARY OLD.valor)
 OR NOT(BINARY NEW.fuente_id <=> BINARY OLD.fuente_id) OR NOT(BINARY NEW.texto_literal <=> BINARY OLD.texto_literal)
 OR NOT(BINARY NEW.fuente_secundaria_id <=> BINARY OLD.fuente_secundaria_id)
 OR NOT(BINARY NEW.localizador <=> BINARY OLD.localizador) OR NOT(BINARY NEW.fecha_dato <=> BINARY OLD.fecha_dato)
 OR NOT(BINARY NEW.estado_evidencia <=> BINARY OLD.estado_evidencia) OR NOT(BINARY NEW.vigencia <=> BINARY OLD.vigencia)
 OR NOT(BINARY NEW.serie_id <=> BINARY OLD.serie_id) OR NEW.version<>OLD.version
 OR NOT(BINARY NEW.anterior_id <=> BINARY OLD.anterior_id) OR NEW.es_demo<>OLD.es_demo
 OR NOT(BINARY NEW.razonamiento <=> BINARY OLD.razonamiento) OR BINARY NEW.motivo_version<>BINARY OLD.motivo_version
 OR BINARY NEW.autor<>BINARY OLD.autor OR NEW.creada_en<>OLD.creada_en
 OR OLD.es_historico=1 OR NEW.es_historico<>1 THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Afirmación inmutable: inserte una versión nueva; solo se permite marcar la actual como histórica';
 END IF;
END$$

CREATE TRIGGER afirmacion_no_borrar BEFORE DELETE ON afirmacion FOR EACH ROW
BEGIN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No se elimina evidencia ni historial';
END$$

CREATE TRIGGER fuente_no_cambiar BEFORE UPDATE ON fuente FOR EACH ROW
BEGIN
 IF EXISTS(SELECT 1 FROM afirmacion WHERE fuente_id=OLD.id) THEN
   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fuente citada inmutable; registre una fuente nueva';
 END IF;
END$$
DELIMITER ;
