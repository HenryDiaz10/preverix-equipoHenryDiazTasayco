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
