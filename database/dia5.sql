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
