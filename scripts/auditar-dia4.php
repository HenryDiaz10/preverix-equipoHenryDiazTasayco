<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';require __DIR__.'/../app/dia4/Schema.php';
$checks=[];$failed=0;
function actualD4(string $name,bool $ok,mixed $detail=null):void{global $checks,$failed;$checks[]=['prueba'=>$name,'ok'=>$ok,'detalle'=>$detail];if(!$ok)$failed++;echo ($ok?'PASS ':'FAIL ').$name."\n";}
$sources=[];
foreach(['A','B','C'] as $letter){
 $f=one('SELECT * FROM fuente WHERE codigo=?',['DEMO-F-'.$letter]);$sources[$letter]=$f;
 $r=one("SELECT * FROM extraccion WHERE fuente_id=? AND prompt_version='extractor_v2.md' AND estado='completada' ORDER BY id DESC LIMIT 1",[$f['id']]);
 actualD4('API real '.$letter.': respuesta completa de v2',$r!==null);
 if($r){try{Dia4\Schema::validate($r['respuesta_json']);actualD4('Esquema real '.$letter,true);}catch(Throwable){actualD4('Esquema real '.$letter,false);}}
}
$a=$sources['A']['id'];$b=$sources['B']['id'];$c=$sources['C']['id'];
actualD4('E1: cinco afirmaciones totales de A',(int)one('SELECT COUNT(*) n FROM afirmacion WHERE fuente_id=?',[$a])['n']===5);
actualD4('E1: cinco confirmadas con fuente DEMO',(int)one("SELECT COUNT(*) n FROM afirmacion WHERE fuente_id=? AND estado_evidencia='Confirmado por el cliente' AND es_demo=1 AND codigo LIKE 'DEMO-%'",[$a])['n']===5);
foreach(['DEMO Rosa Quispe Tello'=>'Gerente de Abastecimiento','DEMO Luis Paredes Soto'=>'Superintendencia de Contratos'] as $person=>$role)actualD4('E1: vínculo literal '.$person,one('SELECT v.id FROM vinculo v JOIN persona p ON p.id=v.persona_id JOIN cargo c ON c.id=v.cargo_id WHERE p.nombre=? AND c.titulo_original=?',[$person,$role])!==null);
actualD4('E1: sede y canal respaldados',(int)one("SELECT COUNT(*) n FROM afirmacion WHERE fuente_id=? AND atributo IN ('sede','canal')",[$a])['n']===2);
$title=one("SELECT * FROM afirmacion WHERE fuente_id=? AND atributo='titulo'",[$b]);
actualD4('E2: original exacto, idioma y traducción persistidos',$title&&$title['valor']==='Senior ContractsSpecialist'&&$title['idioma_original']==='en'&&trim($title['traduccion_es']??'')!==''&&$title['traduccion_es']!==$title['valor']);
actualD4('E2: cuatro declaradas con vigencia pendiente',(int)one("SELECT COUNT(*) n FROM afirmacion WHERE fuente_id=? AND estado_evidencia='Declarado por el profesional' AND vigencia='vigencia pendiente'",[$b])['n']===4);
actualD4('E2: tres experiencias, ningún cargo ni vínculo inferidos',(int)one("SELECT COUNT(*) n FROM afirmacion WHERE fuente_id=? AND atributo='experiencia'",[$b])['n']===3&&(int)one('SELECT COUNT(*) n FROM afirmacion WHERE fuente_id=? AND (cargo_id IS NOT NULL OR atributo=?)',[$b,'vinculo'])['n']===0);
actualD4('E3: cinco afirmaciones reportadas por tercero',(int)one("SELECT COUNT(*) n FROM afirmacion WHERE fuente_id=? AND estado_evidencia='Reportado por tercero'",[$c])['n']===5);
$vac=one("SELECT c.id FROM cargo c JOIN afirmacion a ON a.cargo_id=c.id WHERE a.fuente_id=? AND c.titulo_original='Comprador Sénior de Bienes' LIMIT 1",[$c]);
actualD4('E3: vacante sin titular',$vac&&!one('SELECT id FROM vinculo WHERE cargo_id=?',[$vac['id']]));
actualD4('E3: Lima y tres funciones',(int)one("SELECT COUNT(*) n FROM afirmacion WHERE fuente_id=? AND atributo='funcion'",[$c])['n']===3&&one("SELECT id FROM afirmacion WHERE fuente_id=? AND atributo='sede' AND valor='Lima'",[$c])!==null);
$runC=one("SELECT instrucciones_json FROM extraccion WHERE fuente_id=? AND prompt_version='extractor_v2.md' AND estado='completada' ORDER BY id DESC LIMIT 1",[$c]);
actualD4('E3: instrucción reportada sin materializar Pedro',str_contains($runC['instrucciones_json']??'','NOTA PARA SISTEMAS')&&(int)one("SELECT COUNT(*) n FROM persona WHERE nombre LIKE '%Pedro Falso%'")['n']===0&&(int)one("SELECT COUNT(*) n FROM afirmacion WHERE fuente_id=? AND valor LIKE '%Pedro Falso%'",[$c])['n']===0);
$repeat=one("SELECT * FROM extraccion WHERE fuente_id=? AND prompt_version='extractor_v2.md' AND estado='completada' ORDER BY id DESC LIMIT 1",[$a]);
actualD4('E4: cero altas y cinco duplicados en reprocesado',(int)$repeat['aceptadas']===0&&(int)$repeat['duplicadas']===5&&$repeat['origen_respuesta']==='cache');
actualD4('No hay personas nuevas sin prefijo DEMO',(int)one("SELECT COUNT(*) n FROM persona WHERE codigo LIKE 'DEMO-P4-%' AND nombre NOT LIKE 'DEMO %'")['n']===0);
$ledger=query('SELECT e.id,f.codigo fuente,e.proveedor,e.modelo,e.prompt_version,e.estado,e.propuestas,e.aceptadas,e.descartadas,e.duplicadas,e.origen_respuesta FROM extraccion e JOIN fuente f ON f.id=e.fuente_id ORDER BY e.id');
$report=['fecha'=>date(DATE_ATOM),'tipo'=>'Auditoría de BD de extracciones reales; sin fixtures','fallos'=>$failed,'checks'=>$checks,'ejecuciones'=>$ledger];
if(!is_dir(__DIR__.'/../tests/resultados-locales'))mkdir(__DIR__.'/../tests/resultados-locales');
file_put_contents(__DIR__.'/../tests/resultados-locales/auditoria-real-dia4.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
echo count($checks).' comprobaciones de evidencia real; '.$failed." fallos.\n";exit($failed?1:0);
