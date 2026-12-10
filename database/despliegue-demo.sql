-- PREVERIX v1.0 · Script único de despliegue para hosting PHP/MySQL (sin CREATE DATABASE ni root)
-- Selecciona previamente tu base vacía en phpMyAdmin e importa este archivo.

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
 CHECK (nombre LIKE 'Persona Ejemplo %' OR BINARY nombre LIKE 'DEMO %')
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
 CHECK (atributo IN ('razon_social','nombre_comercial','dominio_oficial','alias_es','alias_en','titulo_original','nombre','especialidad','observacion','titulo','familia','nivel','sede','funcion','vinculo','canal','experiencia'))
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

-- Extensiones de columnas del Día 4 (equivalente a scripts/migrar-dia4.php)
ALTER TABLE fuente ADD COLUMN tipo_fuente ENUM('oficial_cliente','declaracion_profesional','tercero') NOT NULL DEFAULT 'tercero';
ALTER TABLE organizacion ADD COLUMN es_demo BOOLEAN NOT NULL DEFAULT 0;
ALTER TABLE organizacion ADD COLUMN codigo VARCHAR(40) NULL UNIQUE;
ALTER TABLE cargo ADD COLUMN estado_evidencia VARCHAR(60) NULL;
ALTER TABLE cargo ADD COLUMN vigencia VARCHAR(30) NULL;
ALTER TABLE cargo MODIFY familia VARCHAR(80) NOT NULL, MODIFY nivel VARCHAR(50) NOT NULL;
ALTER TABLE afirmacion ADD COLUMN idioma_original ENUM('es','en') NULL;
ALTER TABLE afirmacion ADD COLUMN traduccion_es VARCHAR(4000) NULL;

-- Tablas adicionales; la migración de columnas y restricciones está en scripts/migrar-dia4.php.
CREATE TABLE IF NOT EXISTS extraccion (
 id INT PRIMARY KEY AUTO_INCREMENT,
 fuente_id INT NOT NULL,
 proveedor VARCHAR(30) NOT NULL,
 modelo VARCHAR(100) NOT NULL,
 prompt_version VARCHAR(50) NOT NULL,
 estado VARCHAR(30) NOT NULL DEFAULT 'en proceso',
 intentos INT NOT NULL DEFAULT 0,
 propuestas INT NOT NULL DEFAULT 0,
 aceptadas INT NOT NULL DEFAULT 0,
 descartadas INT NOT NULL DEFAULT 0,
 duplicadas INT NOT NULL DEFAULT 0,
 respuesta_json LONGTEXT NULL,
 instrucciones_json TEXT NULL,
 error_resumen VARCHAR(400) NULL,
 creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(fuente_id) REFERENCES fuente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS descarte (
 id INT PRIMARY KEY AUTO_INCREMENT,
 extraccion_id INT NOT NULL,
 fuente_id INT NOT NULL,
 indice INT NULL,
 regla VARCHAR(10) NOT NULL,
 motivo VARCHAR(500) NOT NULL,
 propuesta_json TEXT NULL,
 creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(extraccion_id) REFERENCES extraccion(id),
 FOREIGN KEY(fuente_id) REFERENCES fuente(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS ingesta_clave (
 huella CHAR(64) PRIMARY KEY,
 afirmacion_id INT NOT NULL,
 FOREIGN KEY(afirmacion_id) REFERENCES afirmacion(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE extraccion ADD COLUMN origen_respuesta ENUM('api','cache') NOT NULL DEFAULT 'api';

-- PREVERIX Día 5: tablas adicionales para plan R01, informes de auditoría (n8n) y trazabilidad del agente.
-- La migración de columnas adicionales en accion está en scripts/migrar-dia5.php.

CREATE TABLE IF NOT EXISTS plan_r01 (
 id INT PRIMARY KEY AUTO_INCREMENT,
 expediente_id INT NOT NULL,
 proveedor VARCHAR(30) NOT NULL,
 modelo VARCHAR(100) NOT NULL,
 prompt_version VARCHAR(50) NOT NULL,
 estado ENUM('propuesto','aceptado','rechazado') NOT NULL DEFAULT 'propuesto',
 plan_json LONGTEXT NOT NULL,
 herramientas_json LONGTEXT NULL,
 vacios_json TEXT NULL,
 advertencia VARCHAR(400) NOT NULL,
 aceptado_por VARCHAR(100) NULL,
 aceptado_en TIMESTAMP NULL,
 creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (expediente_id) REFERENCES expediente(id),
 CHECK (CHAR_LENGTH(TRIM(advertencia)) > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plan_r01_paso (
 id INT PRIMARY KEY AUTO_INCREMENT,
 plan_r01_id INT NOT NULL,
 paso INT NOT NULL,
 accion TEXT NOT NULL,
 cargo_o_canal VARCHAR(200) NOT NULL,
 pertinencia ENUM('alta','media','baja') NOT NULL,
 confianza VARCHAR(80) NOT NULL,
 afirmaciones_citadas_json TEXT NOT NULL,
 es_verificacion BOOLEAN NOT NULL DEFAULT 0,
 simulado BOOLEAN NOT NULL DEFAULT 0,
 accion_id INT NULL,
 UNIQUE (plan_r01_id, paso),
 FOREIGN KEY (plan_r01_id) REFERENCES plan_r01(id),
 FOREIGN KEY (accion_id) REFERENCES accion(id),
 CHECK (paso >= 1 AND paso <= 8),
 CHECK (es_verificacion IN (0,1) AND simulado IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS informe_auditoria (
 id INT PRIMARY KEY AUTO_INCREMENT,
 expediente_id INT NOT NULL DEFAULT 1,
 origen VARCHAR(60) NOT NULL DEFAULT 'n8n',
 total_vacios INT NOT NULL DEFAULT 0,
 estado_auditoria VARCHAR(60) NOT NULL DEFAULT 'con_vacios',
 resumen VARCHAR(1000) NOT NULL,
 auditoria_json LONGTEXT NULL,
 creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (expediente_id) REFERENCES expediente(id),
 CHECK (CHAR_LENGTH(TRIM(resumen)) > 0 AND CHAR_LENGTH(resumen) <= 1000),
 CHECK (estado_auditoria IN ('con_vacios','sin_vacios_detectados'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agente_consulta (
 id INT PRIMARY KEY AUTO_INCREMENT,
 expediente_id INT NOT NULL DEFAULT 1,
 proveedor VARCHAR(30) NOT NULL,
 modelo VARCHAR(100) NOT NULL,
 prompt_version VARCHAR(50) NOT NULL,
 modo ENUM('consulta','plan_r01') NOT NULL DEFAULT 'consulta',
 pregunta TEXT NOT NULL,
 respuesta TEXT NOT NULL,
 herramientas_json LONGTEXT NULL,
 plan_r01_id INT NULL,
 rechazada_escritura BOOLEAN NOT NULL DEFAULT 0,
 creada_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (expediente_id) REFERENCES expediente(id),
 FOREIGN KEY (plan_r01_id) REFERENCES plan_r01(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Datos consultados el 2026-12-06 (America/Lima). Personas y cargos ficticios.
SET NAMES utf8mb4;
START TRANSACTION;
INSERT INTO organizacion (id,razon_social,nombre_comercial,alias_es,alias_en,dominio_oficial) VALUES
(1,'Minera Las Bambas S.A.','Las Bambas','Las Bambas','Las Bambas','www.lasbambas.com');

INSERT INTO fuente (id,codigo,titulo,referencia,autor,localizador,texto_saneado,fecha_consulta,fecha_dato,es_demo,es_oficial_validada,origen_independiente) VALUES
(1,'OFICIAL-01','Política de privacidad','https://www.lasbambas.com/terminos-terminos-y-condiciones','Las Bambas','Secciones I, II y fecha de modificación','Minera Las Bambas S.A.
www.lasbambas.com','2026-12-06','2023-12-20',0,1,'Las Bambas'),
(2,'OFICIAL-02','Proveedores, versión español','https://www.lasbambas.com/index.php/proveedores','Las Bambas','Encabezado y marca institucional','Las Bambas
www.lasbambas.com','2026-12-06',NULL,0,1,'Las Bambas'),
(3,'OFICIAL-03','Suppliers, English version','https://www.lasbambas.com/accesos-directos-suppliers','Las Bambas','Marca institucional de la página en inglés','Las Bambas','2026-12-06',NULL,0,1,'Las Bambas'),
(4,'DEMO-F01','Escenario académico A','demo://escenario-1','Equipo del reto (simulación)','Listado sintético; no es un hallazgo','ESCENARIO SIMULADO. No describe cargos ni trabajadores reales de Las Bambas.
Supply Chain Manager
Head of Procurement
Especialista de abastecimiento
Gerente de compras de bienes
Jefe de compras de bienes
Comprador de materiales FRP
Gerente de materiales y almacenes
Superintendente de almacenes
Analista de inventarios
Especialista de logística
Persona Ejemplo Uno
Persona Ejemplo Dos
Persona Ejemplo Tres
Persona Ejemplo Cuatro
Persona Ejemplo Cinco
Persona Ejemplo Seis
Persona Ejemplo Siete
Persona Ejemplo Ocho
Rejillas y plataformas FRP
Tuberías PRFV
Comprador de componentes FRP','2026-12-06','2026-12-01',1,0,'DEMO-origen-1'),
(5,'DEMO-F02','Escenario académico B','demo://escenario-2','Equipo del reto (simulación)','Listado sintético; no es un hallazgo','ESCENARIO SIMULADO. No describe cargos ni trabajadores reales de Las Bambas.
Supply Chain Manager
Head of Procurement
Especialista de abastecimiento
Gerente de compras de bienes
Jefe de compras de bienes
Comprador de materiales FRP
Gerente de materiales y almacenes
Superintendente de almacenes
Analista de inventarios
Especialista de logística
Persona Ejemplo Uno
Persona Ejemplo Dos
Persona Ejemplo Tres
Persona Ejemplo Cuatro
Persona Ejemplo Cinco
Persona Ejemplo Seis
Persona Ejemplo Siete
Persona Ejemplo Ocho
Rejillas y plataformas FRP
Tuberías PRFV
Comprador de componentes FRP','2026-12-06','2026-12-01',1,0,'DEMO-origen-2'),
(6,'DEMO-F03','Escenario académico C','demo://escenario-3','Equipo del reto (simulación)','Listado sintético; no es un hallazgo','ESCENARIO SIMULADO. No describe cargos ni trabajadores reales de Las Bambas.
Supply Chain Manager
Head of Procurement
Especialista de abastecimiento
Gerente de compras de bienes
Jefe de compras de bienes
Comprador de materiales FRP
Gerente de materiales y almacenes
Superintendente de almacenes
Analista de inventarios
Especialista de logística
Persona Ejemplo Uno
Persona Ejemplo Dos
Persona Ejemplo Tres
Persona Ejemplo Cuatro
Persona Ejemplo Cinco
Persona Ejemplo Seis
Persona Ejemplo Siete
Persona Ejemplo Ocho
Rejillas y plataformas FRP
Tuberías PRFV
Comprador de componentes FRP','2026-12-06','2026-12-01',1,0,'DEMO-origen-3');

INSERT INTO cargo (id,codigo,organizacion_id,titulo_original,idioma_original,traduccion_es,familia,nivel,es_demo) VALUES
(1,'DEMO-C01',1,'Supply Chain Manager','en','Gerente de cadena de suministro','Dirección de la cadena de suministro','Gerencia',1),
(2,'DEMO-C02',1,'Head of Procurement','en','Jefe de abastecimiento','Dirección de la cadena de suministro','Jefatura/superintendencia',1),
(3,'DEMO-C03',1,'Especialista de abastecimiento','es',NULL,'Dirección de la cadena de suministro','Profesional',1),
(4,'DEMO-C04',1,'Gerente de compras de bienes','es',NULL,'Compras de bienes','Gerencia',1),
(5,'DEMO-C05',1,'Jefe de compras de bienes','es',NULL,'Compras de bienes','Jefatura/superintendencia',1),
(6,'DEMO-C06',1,'Comprador de materiales FRP','es',NULL,'Compras de bienes','Profesional',1),
(7,'DEMO-C07',1,'Gerente de materiales y almacenes','es',NULL,'Materiales y almacenes','Gerencia',1),
(8,'DEMO-C08',1,'Superintendente de almacenes','es',NULL,'Materiales y almacenes','Jefatura/superintendencia',1),
(9,'DEMO-C09',1,'Analista de inventarios','es',NULL,'Materiales y almacenes','Profesional',1),
(10,'DEMO-C10',1,'Especialista de logística','es',NULL,'Materiales y almacenes','Gerencia',1);

INSERT INTO persona (id,codigo,nombre,es_demo) VALUES
(1,'DEMO-P01','Persona Ejemplo Uno',1),
(2,'DEMO-P02','Persona Ejemplo Dos',1),
(3,'DEMO-P03','Persona Ejemplo Tres',1),
(4,'DEMO-P04','Persona Ejemplo Cuatro',1),
(5,'DEMO-P05','Persona Ejemplo Cinco',1),
(6,'DEMO-P06','Persona Ejemplo Seis',1),
(7,'DEMO-P07','Persona Ejemplo Siete',1),
(8,'DEMO-P08','Persona Ejemplo Ocho',1);

INSERT INTO vinculo (id,codigo,organizacion_id,persona_id,cargo_id,fecha_inicio,fecha_fin,es_demo) VALUES
(1,'DEMO-V01',1,1,1,NULL,NULL,1),
(2,'DEMO-V02',1,2,2,NULL,NULL,1),
(3,'DEMO-V03',1,3,3,NULL,NULL,1),
(4,'DEMO-V04',1,4,4,NULL,NULL,1),
(5,'DEMO-V05',1,5,5,NULL,NULL,1),
(6,'DEMO-V06',1,6,6,NULL,NULL,1),
(7,'DEMO-V07',1,7,NULL,NULL,NULL,1),
(8,'DEMO-V08',1,8,NULL,NULL,NULL,1);

INSERT INTO afirmacion (id,codigo,organizacion_id,cargo_id,persona_id,atributo,valor,fuente_id,fuente_secundaria_id,texto_literal,localizador,fecha_dato,estado_evidencia,vigencia,serie_id,version,anterior_id,es_historico,es_demo,razonamiento,motivo_version) VALUES
(1,'A001',1,NULL,NULL,'razon_social','Minera Las Bambas S.A.',1,NULL,'Minera Las Bambas S.A.','Fragmento conservado en la fuente','2023-12-20','Confirmado por el cliente','vigencia pendiente','SERIE-1',1,NULL,0,0,NULL,'Carga inicial revisada para el reto'),
(2,'A002',1,NULL,NULL,'nombre_comercial','Las Bambas',2,NULL,'Las Bambas','Fragmento conservado en la fuente',NULL,'Confirmado por el cliente','vigencia pendiente','SERIE-2',1,NULL,0,0,NULL,'Carga inicial revisada para el reto'),
(3,'A003',1,NULL,NULL,'dominio_oficial','www.lasbambas.com',1,NULL,'www.lasbambas.com','Fragmento conservado en la fuente','2023-12-20','Confirmado por el cliente','vigencia pendiente','SERIE-3',1,NULL,0,0,NULL,'Carga inicial revisada para el reto'),
(4,'A004',1,NULL,NULL,'alias_es','Las Bambas',2,NULL,'Las Bambas','Fragmento conservado en la fuente',NULL,'Confirmado por el cliente','vigencia pendiente','SERIE-4',1,NULL,0,0,NULL,'Carga inicial revisada para el reto'),
(5,'A005',1,NULL,NULL,'alias_en','Las Bambas',3,NULL,'Las Bambas','Fragmento conservado en la fuente',NULL,'Confirmado por el cliente','vigencia pendiente','SERIE-5',1,NULL,0,0,NULL,'Carga inicial revisada para el reto'),
(6,'DEMO-A006',NULL,1,NULL,'titulo_original','Supply Chain Manager',4,NULL,'Supply Chain Manager','Fragmento conservado en la fuente','2026-12-01','Confirmado por el cliente','vigente con evidencia','SERIE-6',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(7,'DEMO-A007',NULL,2,NULL,'titulo_original','Head of Procurement',4,NULL,'Head of Procurement','Fragmento conservado en la fuente','2026-12-01','Sugerido por PREVERIX','vigente con evidencia','SERIE-7',1,NULL,0,1,'Inferencia del escenario DEMO: pertinencia del abastecimiento para FRP; no confirma autoridad.','Carga inicial revisada para el reto'),
(8,'DEMO-A008',NULL,3,NULL,'titulo_original','Especialista de abastecimiento',4,NULL,'Especialista de abastecimiento','Fragmento conservado en la fuente','2026-12-01','Declarado por el profesional','vigente con evidencia','SERIE-8',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(9,'DEMO-A009',NULL,4,NULL,'titulo_original','Gerente de compras de bienes',4,NULL,'Gerente de compras de bienes','Fragmento conservado en la fuente','2026-12-01','Reportado por tercero','vigente con evidencia','SERIE-9',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(10,'DEMO-A010',NULL,5,NULL,'titulo_original','Jefe de compras de bienes',4,NULL,'Jefe de compras de bienes','Fragmento conservado en la fuente',NULL,'Pendiente o en conflicto','vigencia pendiente','SERIE-10',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(11,'DEMO-A011',NULL,6,NULL,'titulo_original','Comprador de materiales FRP',4,NULL,'Comprador de materiales FRP','Fragmento conservado en la fuente','2026-12-01','Validado por el usuario','vigente con evidencia','SERIE-11',1,NULL,1,1,'Validación didáctica del usuario sobre el escenario ficticio.','Carga inicial revisada para el reto'),
(12,'DEMO-A012',NULL,7,NULL,'titulo_original','Gerente de materiales y almacenes',4,5,'Gerente de materiales y almacenes','Fragmento conservado en la fuente','2026-12-01','Corroborado por fuentes independientes','vigente con evidencia','SERIE-12',1,NULL,0,1,'Dos documentos ficticios con orígenes DEMO distintos coinciden en el título; independencia simulada, no evidencia real.','Carga inicial revisada para el reto'),
(13,'DEMO-A013',NULL,8,NULL,'titulo_original','Superintendente de almacenes',4,NULL,'Superintendente de almacenes','Fragmento conservado en la fuente','2026-12-01','Confirmado por el cliente','vigente con evidencia','SERIE-13',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(14,'DEMO-A014',NULL,9,NULL,'titulo_original','Analista de inventarios',4,NULL,'Analista de inventarios','Fragmento conservado en la fuente','2026-12-01','Sugerido por PREVERIX','histórico','SERIE-14',1,NULL,0,1,'Inferencia didáctica sobre el escenario DEMO; no confirma autoridad','Carga inicial revisada para el reto'),
(15,'DEMO-A015',NULL,10,NULL,'titulo_original','Especialista de logística',4,NULL,'Especialista de logística','Fragmento conservado en la fuente','2026-12-01','Declarado por el profesional','vigente con evidencia','SERIE-15',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(16,'DEMO-A016',NULL,NULL,1,'nombre','Persona Ejemplo Uno',5,NULL,'Persona Ejemplo Uno','Fragmento conservado en la fuente','2026-12-01','Confirmado por el cliente','vigente con evidencia','SERIE-16',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(17,'DEMO-A017',NULL,NULL,2,'nombre','Persona Ejemplo Dos',5,NULL,'Persona Ejemplo Dos','Fragmento conservado en la fuente','2026-12-01','Sugerido por PREVERIX','vigente con evidencia','SERIE-17',1,NULL,0,1,'Hipótesis didáctica sobre un nombre ficticio, no una persona real.','Carga inicial revisada para el reto'),
(18,'DEMO-A018',NULL,NULL,3,'nombre','Persona Ejemplo Tres',5,NULL,'Persona Ejemplo Tres','Fragmento conservado en la fuente','2026-12-01','Declarado por el profesional','vigente con evidencia','SERIE-18',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(19,'DEMO-A019',NULL,NULL,4,'nombre','Persona Ejemplo Cuatro',5,NULL,'Persona Ejemplo Cuatro','Fragmento conservado en la fuente','2026-12-01','Reportado por tercero','vigente con evidencia','SERIE-19',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(20,'DEMO-A020',NULL,NULL,5,'nombre','Persona Ejemplo Cinco',5,NULL,'Persona Ejemplo Cinco','Fragmento conservado en la fuente','2026-12-01','Pendiente o en conflicto','vigente con evidencia','SERIE-20',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(21,'DEMO-A021',NULL,NULL,6,'nombre','Persona Ejemplo Seis',5,NULL,'Persona Ejemplo Seis','Fragmento conservado en la fuente','2026-12-01','Validado por el usuario','vigente con evidencia','SERIE-21',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(22,'DEMO-A022',NULL,NULL,7,'nombre','Persona Ejemplo Siete',5,NULL,'Persona Ejemplo Siete','Fragmento conservado en la fuente','2026-12-01','Reportado por tercero','vigente con evidencia','SERIE-22',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(23,'DEMO-A023',NULL,NULL,8,'nombre','Persona Ejemplo Ocho',5,NULL,'Persona Ejemplo Ocho','Fragmento conservado en la fuente','2026-12-01','Confirmado por el cliente','vigente con evidencia','SERIE-23',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(24,'DEMO-A024',NULL,6,NULL,'especialidad','Rejillas y plataformas FRP',6,NULL,'Rejillas y plataformas FRP','Fragmento conservado en la fuente','2026-12-01','Reportado por tercero','vigente con evidencia','SERIE-24',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(25,'DEMO-A025',NULL,8,NULL,'especialidad','Tuberías PRFV',6,NULL,'Tuberías PRFV','Fragmento conservado en la fuente','2026-12-01','Pendiente o en conflicto','vigencia pendiente','SERIE-25',1,NULL,0,1,NULL,'Carga inicial revisada para el reto'),
(26,'DEMO-A026',NULL,6,NULL,'titulo_original','Comprador de materiales FRP',4,NULL,'Comprador de materiales FRP','Fragmento conservado en la fuente','2026-12-01','Validado por el usuario','vigente con evidencia','SERIE-11',2,11,0,1,'Validación didáctica; conserva el título y añade una revisión documentada.','Segunda revisión DEMO, sin sobrescribir la primera versión');

INSERT INTO expediente (id,organizacion_id,pais,oferta,objetivo,ruta) VALUES
(1,1,'Perú','Rejillas, plataformas y tuberías FRP/PRFV','Organizar una ruta de ingreso comercial respaldada por evidencia hasta recibir una primera RFQ por un canal oficial, sin garantizar venta.','R01');

INSERT INTO celda_matriz (id,codigo,expediente_id,familia,nivel,prioridad,consulta_es,consulta_en) VALUES
(1,'M-01',1,'Dirección de la cadena de suministro','Gerencia','P2',NULL,NULL),
(2,'M-02',1,'Dirección de la cadena de suministro','Jefatura/superintendencia','P2',NULL,NULL),
(3,'M-03',1,'Dirección de la cadena de suministro','Profesional','P3',NULL,NULL),
(4,'M-04',1,'Compras de bienes','Gerencia','P2',NULL,NULL),
(5,'M-05',1,'Compras de bienes','Jefatura/superintendencia','P1','"Minera Las Bambas" "jefe de compras"','"Las Bambas" "head of procurement"'),
(6,'M-06',1,'Compras de bienes','Profesional','P1','"Minera Las Bambas" "comprador"','"Las Bambas" "buyer"'),
(7,'M-07',1,'Materiales y almacenes','Gerencia','P3',NULL,NULL),
(8,'M-08',1,'Materiales y almacenes','Jefatura/superintendencia','P1','"Las Bambas" "superintendente de almacenes"','"Las Bambas" "warehouse superintendent"'),
(9,'M-09',1,'Materiales y almacenes','Profesional','P2',NULL,NULL);

INSERT INTO accion (expediente_id,paso,orden,responsable,fecha_prevista,estado,motivo) VALUES
(1,'Registro',1,'Henry Díaz Tasayco','2026-12-07','pendiente','Plan académico pendiente; no acredita gestiones ni RFQ real.'),
(1,'Categoría',2,'Henry Díaz Tasayco','2026-12-08','pendiente','Plan académico pendiente; no acredita gestiones ni RFQ real.'),
(1,'Interlocutor',3,'Henry Díaz Tasayco','2026-12-09','pendiente','Plan académico pendiente; no acredita gestiones ni RFQ real.'),
(1,'Presentación',4,'Henry Díaz Tasayco','2026-12-10','pendiente','Plan académico pendiente; no acredita gestiones ni RFQ real.'),
(1,'Evaluación',5,'Henry Díaz Tasayco','2026-12-11','pendiente','Plan académico pendiente; no acredita gestiones ni RFQ real.'),
(1,'Solicitud de cotización',6,'Henry Díaz Tasayco','2026-12-12','pendiente','Plan académico pendiente; no acredita gestiones ni RFQ real.');

COMMIT;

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

-- Nota: en hostings gratuitos donde el usuario MySQL no tenga privilegio TRIGGER,
-- las tablas y datos anteriores ya quedan 100% operativos y PHP aplica las mismas validaciones.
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
 IF NEW.organizacion_id IS NOT NULL THEN SELECT es_demo INTO sujeto_demo FROM organizacion WHERE id=NEW.organizacion_id; END IF;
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
 IF NOT(BINARY NEW.idioma_original <=> BINARY OLD.idioma_original) OR NOT(BINARY NEW.traduccion_es <=> BINARY OLD.traduccion_es) OR NOT(BINARY NEW.codigo <=> BINARY OLD.codigo) OR NOT(BINARY NEW.organizacion_id <=> BINARY OLD.organizacion_id)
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

