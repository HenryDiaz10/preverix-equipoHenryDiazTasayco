<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../scripts/sql-import.php';
$c=require __DIR__.'/../app/config.local.php';
$admin=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';charset=utf8mb4',$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$testName='preverix_test_'.date('Ymd_His').'_'.bin2hex(random_bytes(3));
define('PREVERIX_TEST_DATABASE',$testName);
$admin->exec('CREATE DATABASE `'.$testName.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$admin->exec('USE `'.$testName.'`');
$results=[];$fail=0;
function check(string $name,bool $ok,string $detail=''): void {
 global $results,$fail;$results[]=[$name,$ok,$detail];if(!$ok)$fail++;echo ($ok?'PASS ':'FAIL ').$name.($detail?' — '.$detail:'')."\n";
}
function rejectSQL(string $name,string $sql,string $expected=''): void {
 $p=db();$p->beginTransaction();
 try{$p->exec($sql);check($name,false,'La base aceptó la entrada inválida');}
 catch(PDOException $e){check($name,$expected===''||str_contains($e->getMessage(),$expected),'SQLSTATE '.$e->getCode().($expected?' · '.$expected:''));}
 finally{if($p->inTransaction())$p->rollBack();}
}
try {
 importarSQL($admin,__DIR__.'/../database/schema.sql');importarSQL($admin,__DIR__.'/../database/seed.sql');
 require __DIR__.'/../app/bootstrap.php';
 check('Instalación limpia: schema.sql + seed.sql',true,'MariaDB '.$admin->query('SELECT VERSION()')->fetchColumn());
 $n=one('SELECT COUNT(*) n FROM information_schema.tables WHERE table_schema=?',[PREVERIX_TEST_DATABASE]);check('Nueve entidades exactas',(int)$n['n']===9);
 foreach(['organizacion'=>1,'fuente'=>6,'cargo'=>10,'persona'=>8,'vinculo'=>8,'afirmacion'=>26,'celda_matriz'=>9,'expediente'=>1,'accion'=>6] as $t=>$min){$n=one('SELECT COUNT(*) n FROM '.$t);check('Semilla: '.$t,(int)$n['n']===$min,(string)$n['n']);}
 $n=one('SELECT COUNT(DISTINCT estado_evidencia) e,COUNT(DISTINCT vigencia) v,COUNT(DISTINCT serie_id) s FROM afirmacion');check('Siete estados y tres vigencias',(int)$n['e']===7&&(int)$n['v']===3);check('25 afirmaciones distintas + una versión adicional',(int)$n['s']===25);
 check('Tres fuentes oficiales, tres DEMO',(int)one('SELECT COUNT(*) n FROM fuente WHERE es_demo=0 AND es_oficial_validada=1')['n']===3&&(int)one('SELECT COUNT(*) n FROM fuente WHERE es_demo=1')['n']===3);
 check('Datos oficiales de organización, tres fuentes distintas',(int)one('SELECT COUNT(DISTINCT fuente_id) n FROM afirmacion WHERE organizacion_id=1')['n']===3);
 check('Todas las personas son DEMO',(int)one("SELECT COUNT(*) n FROM persona WHERE es_demo=1 AND codigo LIKE 'DEMO-%'")['n']===8);
 check('Tres familias y tres niveles',(int)one('SELECT COUNT(DISTINCT familia) f FROM cargo')['f']===3&&(int)one('SELECT COUNT(DISTINCT nivel) n FROM cargo')['n']===3);
 check('V2: dos títulos ingleses y traducciones separadas',(int)one("SELECT COUNT(*) n FROM cargo WHERE idioma_original='en' AND traduccion_es IS NOT NULL AND titulo_original<>traduccion_es")['n']===2);
 check('V3: cargos sin titular',(int)one('SELECT COUNT(*) n FROM cargo c LEFT JOIN vinculo v ON v.cargo_id=c.id WHERE v.id IS NULL')['n']>=2);
 check('V3: dos vínculos sin cargo',(int)one('SELECT COUNT(*) n FROM vinculo WHERE cargo_id IS NULL')['n']===2);
 check('Seis acciones R01 pendientes',(int)one("SELECT COUNT(*) n FROM accion WHERE estado='pendiente'")['n']===6);
 check('Prioridades críticas M-05, M-06, M-08',array_column(query("SELECT codigo FROM celda_matriz WHERE prioridad='P1' ORDER BY codigo"),'codigo')===['M-05','M-06','M-08']);
 check('Sin columnas de correo ni teléfono',(int)one("SELECT COUNT(*) n FROM information_schema.columns WHERE table_schema=? AND (column_name LIKE '%correo%' OR column_name LIKE '%telefono%' OR column_name LIKE '%email%' OR column_name LIKE '%phone%')",[PREVERIX_TEST_DATABASE])['n']===0);
 check('Persona sin campo cargo',(int)one("SELECT COUNT(*) n FROM information_schema.columns WHERE table_schema=? AND table_name='persona' AND column_name LIKE '%cargo%'",[PREVERIX_TEST_DATABASE])['n']===0);
 $base="INSERT INTO afirmacion (codigo,cargo_id,atributo,valor,fuente_id,texto_literal,localizador,estado_evidencia,vigencia,serie_id,es_demo,motivo_version) VALUES ('DEMO-NEG',1,'observacion','Supply Chain Manager',%s,'Supply Chain Manager','Prueba','%s','%s','NEG',1,'Prueba negativa')";
 rejectSQL('V1: INSERT directo sin fuente',sprintf($base,'NULL','Confirmado por el cliente','vigencia pendiente'),'cannot be null');
 rejectSQL('INV-1: fuente inexistente',sprintf($base,'9999','Confirmado por el cliente','vigencia pendiente'),'foreign key');
 rejectSQL('INV-5: estado ajeno al catálogo',sprintf($base,'4','ESTADO INVENTADO','vigencia pendiente'),'CONSTRAINT');
 rejectSQL('INV-5: vigencia ajena al catálogo',sprintf($base,'4','Confirmado por el cliente','VIGENCIA INVENTADA'),'CONSTRAINT');
 rejectSQL('Estados exactos: rechazar cambio de mayúsculas',sprintf($base,'4','confirmado por el cliente','vigencia pendiente'),'CONSTRAINT');
 rejectSQL('INV-4: fecha de consulta obligatoria',"INSERT INTO fuente (codigo,titulo,referencia,autor,localizador,texto_saneado,fecha_consulta,es_demo,es_oficial_validada,origen_independiente) VALUES ('DEMO-NEG','Prueba','demo://prueba','DEMO','Prueba','Prueba',NULL,1,0,'DEMO-NEG')",'cannot be null');
 rejectSQL('INV-8: persona sin prefijo DEMO',"INSERT INTO persona(codigo,nombre,es_demo) VALUES ('PERSONA-NEG','Persona Ejemplo Prueba',1)",'CONSTRAINT');
 rejectSQL('Prefijo DEMO exacto: rechazar minúsculas',"INSERT INTO persona(codigo,nombre,es_demo) VALUES ('demo-NEG','Persona Ejemplo Prueba',1)",'CONSTRAINT');
 rejectSQL('INV-8: persona real rechazada',"INSERT INTO persona(codigo,nombre,es_demo) VALUES ('DEMO-NEG','Nombre ajeno al escenario',0)",'CONSTRAINT');
 rejectSQL('No atribuir simulaciones a fuente real',sprintf($base,'1','Confirmado por el cliente','vigencia pendiente'),'Dato DEMO');
 rejectSQL('INV-6: UPDATE de valor rechazado',"UPDATE afirmacion SET valor='Valor alterado' WHERE id=6",'inmutable');
 rejectSQL('INV-6: tampoco cambiar solo mayúsculas',"UPDATE afirmacion SET valor='SUPPLY CHAIN MANAGER',es_historico=1 WHERE id=6",'inmutable');
 rejectSQL('INV-6: DELETE de evidencia rechazado','DELETE FROM afirmacion WHERE id=6','No se elimina');
 rejectSQL('Fuente citada inmutable',"UPDATE fuente SET texto_saneado='Sustituido' WHERE id=4",'inmutable');
 $data=['tipo'=>'cargo','sujeto_id'=>1,'atributo'=>'observacion','valor'=>'Supply Chain Manager','fuente_id'=>4,'texto_literal'=>'Supply Chain Manager','localizador'=>'Listado sintético','fecha_dato'=>'2026-12-01','estado_evidencia'=>'Confirmado por el cliente','vigencia'=>'vigencia pendiente','motivo_version'=>'Prueba automatizada'];
 try{guardarAfirmacion(array_replace($data,['fuente_id'=>'']));check('V1: servicio rechaza fuente vacía',false);}catch(DomainException $e){check('V1: servicio rechaza fuente vacía',str_contains($e->getMessage(),'fuente'));}
 try{guardarAfirmacion(array_replace($data,['valor'=>'prueba@example.invalid']));check('Contactos rechazados en atributos',false);}catch(DomainException $e){check('Contactos rechazados en atributos',str_contains($e->getMessage(),'contacto'));}
 $old=one('SELECT * FROM afirmacion WHERE id=6');
 $change=array_replace($data,['corregir_id'=>6,'version_esperada'=>1,'valor'=>'Gerencia de abastecimiento FRP (DEMO)','motivo_version'=>'Corrección controlada de aceptación']);
 $newId=guardarAfirmacion($change);$new=one('SELECT * FROM afirmacion WHERE id=?',[$newId]);$historic=one('SELECT * FROM afirmacion WHERE id=6');
 check('V4: nueva versión 2 y anterior histórica',(int)$new['version']===2&&(int)$historic['es_historico']===1&&(int)$new['anterior_id']===6);
 check('V4: contenido y respaldo anterior conservados',$historic['valor']===$old['valor']&&$historic['fuente_id']===$old['fuente_id']&&$historic['texto_literal']===$old['texto_literal']);
 check('Directorio proyecta el título corregido',one('SELECT titulo_original FROM cargo WHERE id=1')['titulo_original']===$new['valor']);
 try{guardarAfirmacion($change);check('Edición obsoleta rechazada',false);}catch(DomainException $e){check('Edición obsoleta rechazada',str_contains($e->getMessage(),'Conflicto'));}
 // Provoca un fallo SQL DESPUÉS de marcar la anterior: CHECK de corroboración sin respaldo.
 $before=one('SELECT * FROM afirmacion WHERE id=7');
 try{guardarAfirmacion(array_replace($data,['corregir_id'=>7,'version_esperada'=>1,'estado_evidencia'=>'Sugerido por PREVERIX','razonamiento'=>'Prueba rollback','fuente_secundaria_id'=>99999]));check('Rollback de corrección fallida',false);}catch(Throwable $e){$after=one('SELECT * FROM afirmacion WHERE id=7');check('Rollback de corrección fallida',$before===$after);}
 check('Una sola versión actual por serie',(int)one('SELECT COUNT(*) n FROM (SELECT serie_id FROM afirmacion GROUP BY serie_id HAVING SUM(es_historico=0)<>1) t')['n']===0);
 check('V5: confirmado y sugerido presentes',(int)one("SELECT COUNT(DISTINCT estado_evidencia) n FROM afirmacion WHERE estado_evidencia IN ('Confirmado por el cliente','Sugerido por PREVERIX') AND es_historico=0")['n']===2);
}catch(Throwable $e){check('Ejecución completa',false,$e->getMessage());}
finally {
 // Solo elimina la base temporal creada por ESTE proceso, nunca la base de la aplicación.
 if(preg_match('/^preverix_test_[0-9]{8}_[0-9]{6}_[a-f0-9]{6}$/',$testName))$admin->exec('DROP DATABASE `'.$testName.'`');
 $out="# Verificación automatizada del Día 3\n\nEjecución real: ".date('Y-m-d H:i:s')." America/Lima. Base temporal limpia; no modifica la demostración.\n\n| Comprobación | Resultado | Evidencia |\n|---|---|---|\n";
 foreach($results as [$name,$ok,$detail])$out.='| '.$name.' | '.($ok?'PASS':'FAIL').' | '.str_replace(["\n",'|'],[' ','/'],$detail)." |\n";
 $out.="\nTotal: ".count($results)." comprobaciones; $fail fallos.\n\nEstas pruebas no reemplazan las cinco demostraciones en video. La revisión visual se registra en la bitácora.\n";
 file_put_contents(__DIR__.'/../docs/pruebas-dia3.md',$out);
}
exit($fail?1:0);
