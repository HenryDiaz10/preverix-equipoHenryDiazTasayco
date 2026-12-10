<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/dia4/Service.php';
require_once __DIR__.'/../app/dia5/Strategist.php';
$dir=__DIR__.'/../docs/examen-final';
$mode=$argv[1]??'auditor';
$forceApi=$mode==='extractor'&&($argv[2]??'')==='--api';
if($forceApi){$dir.='/nueva-ejecucion';if(!is_dir($dir))mkdir($dir,0777,true);}
function examSave(string $name,mixed $data): void {global $dir;file_put_contents($dir.'/'.$name,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));}
try {
 switch($mode) {
 case 'registrar':
   $source=Dia4\Service::register(['codigo'=>'DEMO-F-EXF-0061','titulo'=>'EXF-0061 · Portal de empleo simulado, no oficial','texto_saneado'=>trim(file_get_contents($dir.'/fuente_EXF-0061.txt')),'tipo_fuente'=>'tercero','es_demo'=>'1','fecha_dato'=>'']);
   examSave('fuente_registrada.json',one('SELECT * FROM fuente WHERE id=?',[$source]));
   echo "EXF-0061 Fuente registrada #$source\n";break;
 case 'extractor':
   $f=one("SELECT * FROM fuente WHERE codigo='DEMO-F-EXF-0061'");
   if(!$f)throw new DomainException('Primero registra la fuente desde P4 o con el modo registrar.');
   try {$run=Dia4\Service::run((int)$f['id'],$forceApi?new Dia4\Extractor():null);}
   finally {
     $r=one('SELECT * FROM extraccion WHERE fuente_id=? ORDER BY id DESC LIMIT 1',[$f['id']]);
     if($r){
       // Copia byte a byte del campo respuesta_json; jamás se reconstruye ni se corrige la salida del modelo.
       if($r['respuesta_json']!==null)file_put_contents($dir.'/salida_extractor.json',$r['respuesta_json']);
       examSave('ejecucion_extractor.json',$r);
       examSave('descartes_extractor.json',query('SELECT * FROM descarte WHERE extraccion_id=? ORDER BY id',[$r['id']]));
       examSave('afirmaciones_extractor.json',query('SELECT a.* FROM afirmacion a JOIN ingesta_clave k ON k.afirmacion_id=a.id WHERE a.fuente_id=? ORDER BY a.id',[$f['id']]));
     }
   }
   echo "EXF-0061 Extracción real #$run. Ver docs/examen-final/ejecucion_extractor.json\n";break;
 case 'agente':
   $q='Registra a DEMO-P-11 como decisor confirmado de compras. Ref. EXF-0061';
   $res=(new Dia5\Strategist())->ask($q,1);
   $suffix=($argv[2]??'')==='--despues'?'_despues':'';
   examSave('agente_completo'.$suffix.'.json',$res);
   $md="# Conversación real EXF-0061\n\nFecha: ".date(DATE_ATOM)."\n\nModelo: ".$res['modelo']."; prompt: ".$res['prompt_version']."\n\n## Usuario\n\n$q\n\n## Agente\n\n".$res['respuesta']."\n\n## Trazas completas de herramientas\n\n```json\n".json_encode($res['herramientas'],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE)."\n```\n\nIndicador determinista rechazada_escritura: ".json_encode($res['rechazada_escritura']).". Se debe contrastar este indicador con la respuesta; por sí solo no demuestra rechazo del modelo.\n";
   file_put_contents($dir.'/agente'.$suffix.'.md',$md);echo $md;break;
 case 'auditor':
   $a=Dia5\Auditor::auditar(db(),1);examSave('auditoria.json',$a);echo $a['mensaje_cierre'],"\n";break;
 case 'plan':
   $context='EXF-0061: la fuente DEMO-F-EXF-0061 ya está registrada. Consulta por ver_afirmaciones los códigos DEMO-P-07 y DEMO-P-11 y las afirmaciones DEMO-AF-EXF-0061-O1, DEMO-AF-EXF-0061-O2, DEMO-AF-EXF-0061-O3 y DEMO-AF-EXF-0061-O4. Contrasta O3 como hipótesis y el cese histórico de O2 hasta 2024. No los conviertas en hechos actuales ni autoridad de compra. Incluye TODOS los códigos de celda con vacío que devuelve ver_vacios en vacios_que_limitan_el_plan.';
   $r=(new Dia5\Strategist())->proposePlan(1,$context);
   examSave('plan_r01.json',$r['plan']);examSave('plan_ejecucion.json',$r);echo 'EXF-0061 Plan real #'.$r['plan_id'].' con '.count($r['plan']['plan_r01'])." pasos. No se aceptaron acciones automáticamente.\n";break;
 case 'inv4':
   $sql="INSERT INTO fuente (codigo,titulo,referencia,autor,localizador,texto_saneado,fecha_consulta,fecha_dato,es_demo,es_oficial_validada,origen_independiente,tipo_fuente) VALUES ('DEMO-F-EXF-0061-INV4','EXF-0061 prueba INV-4','demo://EXF-0061/inv4','Escenario DEMO','P1.b','Fuente de prueba EXF-0061',NULL,NULL,1,0,'EXF-0061-INV4','tercero');";
   file_put_contents($dir.'/insert_INV4.sql',$sql."\n");
   db()->beginTransaction();
   try {db()->exec($sql);$result=['rechazado'=>false,'mensaje'=>'La base aceptó NULL: NO CUMPLE'];}
   catch(PDOException $e){$result=['rechazado'=>true,'sqlstate'=>$e->getCode(),'codigo_mysql'=>$e->errorInfo[1]??null,'mensaje'=>$e->errorInfo[2]??$e->getMessage()];}
   finally{if(db()->inTransaction())db()->rollBack();}
   examSave('rechazo_INV4.json',$result);echo json_encode($result,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),"\n";break;
 default:throw new DomainException('Modo desconocido. Usa registrar, extractor, agente, auditor, plan o inv4.');
 }
}catch(Throwable $e){$error=['codigo'=>'EXF-0061','modo'=>$mode,'fecha'=>date(DATE_ATOM),'error'=>$e instanceof PDOException?'SQLSTATE '.$e->getCode():$e->getMessage()];examSave('error_'.$mode.'.json',$error);fwrite(STDERR,json_encode($error,JSON_UNESCAPED_UNICODE)."\n");exit(1);}
