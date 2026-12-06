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

