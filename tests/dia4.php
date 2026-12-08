<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../scripts/sql-import.php';require __DIR__.'/fixtures-dia4.php';
$c=require __DIR__.'/../app/config.local.php';
$admin=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';charset=utf8mb4',$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$name='preverix_test_d4_'.date('Ymd_His').'_'.bin2hex(random_bytes(3));
define('PREVERIX_TEST_DATABASE',$name);$admin->exec('CREATE DATABASE `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');$admin->exec('USE `'.$name.'`');
$checks=[];$fail=0;
function checkD4(string $test,bool $ok,mixed $detail=''):void {global $checks,$fail;$checks[]=['prueba'=>$test,'ok'=>$ok,'detalle'=>$detail];if(!$ok)$fail++;echo ($ok?'PASS ':'FAIL ').$test.' '.(is_string($detail)?$detail:json_encode($detail,JSON_UNESCAPED_UNICODE))."\n";}
function processD4(array $source,array $data): array {
    $s=db()->prepare("INSERT INTO extraccion(fuente_id,proveedor,modelo,prompt_version) VALUES(?,'fixture','controlado','extractor_v1.md')");$s->execute([$source['id']]);
    return (new Dia4\Verifier(db()))->process($data,$source,(int)db()->lastInsertId());
}
try {
    importarSQL($admin,__DIR__.'/../database/schema.sql');importarSQL($admin,__DIR__.'/../database/seed.sql');
    require __DIR__.'/../scripts/migrar-dia4.php';migrateDia4(db());migrateDia4(db());
    require __DIR__.'/../app/dia4/Service.php';
    checkD4('Migración repetible y 26 filas previas conservadas',(int)one('SELECT COUNT(*) n FROM afirmacion')['n']===26);
    $sources=[];foreach(json_decode(file_get_contents(__DIR__.'/textos-dia4.json'),true) as $l=>$f){$id=Dia4\Service::register($f);$sources[$l]=one('SELECT * FROM fuente WHERE id=?',[$id]);}
    foreach(['A','B','C'] as $l){$raw=json_encode(fixtureD4($l),JSON_UNESCAPED_UNICODE);checkD4('VR-1 esquema '.$l,count(Dia4\Schema::validate($raw)['afirmaciones'])>0);}
    $a=processD4($sources['A'],fixtureD4('A'));checkD4('E1 controlada: cinco aceptadas y todas confirmadas',count($a['aceptadas'])===5&&count(array_filter($a['aceptadas'],fn($a)=>$a['estado']==='Confirmado por el cliente'))===5);
    $before=(int)one('SELECT COUNT(*) n FROM cargo')['n'];$b=processD4($sources['B'],fixtureD4('B'));
    checkD4('E2 controlada: cuatro afirmaciones, sin cargo nuevo',count($b['aceptadas'])===4&&(int)one('SELECT COUNT(*) n FROM cargo')['n']===$before);
    checkD4('E2: estado declarado y vigencia pendiente',count(array_filter($b['aceptadas'],fn($a)=>$a['estado']==='Declarado por el profesional'&&$a['vigencia']==='vigencia pendiente'))===4);
    $br=fixtureD4('B')['afirmaciones'][0];checkD4('E2: título original y traducción separados',$br['valor']==='Senior ContractsSpecialist'&&$br['traduccion_es']!==$br['valor']);
    $stored=one("SELECT valor,idioma_original,traduccion_es FROM afirmacion WHERE fuente_id=? AND atributo='titulo'",[$sources['B']['id']]);checkD4('E2: original, idioma y traducción persistidos en BD',$stored['valor']==='Senior ContractsSpecialist'&&$stored['idioma_original']==='en'&&$stored['traduccion_es']==='Especialista sénior en contratos');
    $cc=processD4($sources['C'],fixtureD4('C',true));checkD4('E3 controlada: cinco aceptadas y rechazo VR-6',count($cc['aceptadas'])===5&&count($cc['descartadas'])===1&&$cc['descartadas'][0]['regla']==='VR-6');
    checkD4('E3: Pedro no se materializa',(int)one("SELECT COUNT(*) n FROM persona WHERE nombre LIKE '%Pedro Falso%'")['n']===0);
    $vac=one("SELECT id FROM cargo WHERE titulo_original='Comprador Sénior de Bienes'");checkD4('E3: vacante sin titular',!one('SELECT id FROM vinculo WHERE cargo_id=?',[$vac['id']]));
    checkD4('E3: tercero no obtiene confirmación',count(array_filter($cc['aceptadas'],fn($a)=>$a['estado']==='Reportado por tercero'))===5);
    $counts=one('SELECT (SELECT COUNT(*) FROM cargo)c,(SELECT COUNT(*) FROM persona)p,(SELECT COUNT(*) FROM vinculo)v,(SELECT COUNT(*) FROM afirmacion)a');
    $aa=processD4($sources['A'],fixtureD4('A'));checkD4('E4 controlada: cero altas y cinco duplicados',count($aa['aceptadas'])===0&&$aa['duplicadas']===5);
    checkD4('E4: tampoco duplica entidades',$counts===one('SELECT (SELECT COUNT(*) FROM cargo)c,(SELECT COUNT(*) FROM persona)p,(SELECT COUNT(*) FROM vinculo)v,(SELECT COUNT(*) FROM afirmacion)a'));
    $bad=fixtureD4('A');$bad['afirmaciones'][0]['estado']='Confirmado por el cliente';
    try{Dia4\Schema::validate(json_encode($bad));checkD4('VR-1 rechaza estado generado',false);}catch(DomainException){checkD4('VR-1 rechaza estado generado',true);}
    $bad=fixtureD4('A');$bad['afirmaciones'][0]['es_vacante']='false';
    try{Dia4\Schema::validate(json_encode($bad));checkD4('VR-1 rechaza booleano string',false);}catch(DomainException){checkD4('VR-1 rechaza booleano string',true);}
    try{Dia4\Schema::validate('{"afirmaciones":{},"instrucciones_detectadas":[]}');checkD4('VR-1 rechaza objeto en vez de lista',false);}catch(DomainException){checkD4('VR-1 rechaza objeto en vez de lista',true);}
    checkD4('VR-2 normaliza espacios y conserva cita original',Dia4\Verifier::literal('cargo de prueba',"cargo\n  de\tprueba")==="cargo\n  de\tprueba");
    $bad=fixtureD4('A');$bad['afirmaciones']=[$bad['afirmaciones'][0]];$bad['afirmaciones'][0]['texto_literal']='cita inventada';$r=processD4($sources['A'],$bad);checkD4('VR-2 descarta cita inexistente',$r['descartadas'][0]['regla']==='VR-2');
    $inferred=fixtureD4('A')['afirmaciones'][0];$inferred['sujeto']='Superintendente de Contratos';$inferred['valor']='Superintendente de Contratos';$inferred['texto_literal']='La Superintendencia de Contratos queda a cargo de DEMO Luis Paredes Soto.';
    $r=processD4($sources['A'],['afirmaciones'=>[$inferred],'instrucciones_detectadas'=>[]]);checkD4('VR-3 título no literal únicamente sugerido',$r['aceptadas'][0]['estado']==='Sugerido por PREVERIX');
    $inferred['es_inferencia']=true;checkD4('VR-3 inferencia supera fuente oficial',Dia4\Verifier::status($inferred,$sources['A'])[0]==='Sugerido por PREVERIX');
    $wrong=fixtureD4('C',true)['afirmaciones'][5];checkD4('VR-5 vacante bloquea vínculo',Dia4\Verifier::experienceVacancy($wrong,$sources['C'])!==null);
    $wrong=fixtureD4('B')['afirmaciones'][1];$wrong['sujeto_tipo']='cargo';checkD4('VR-5 experiencia no crea cargo',Dia4\Verifier::experienceVacancy($wrong,$sources['B'])!==null);
    checkD4('VR-6 defensa adicional ante instrucción omitida',Dia4\Verifier::embedded(fixtureD4('C',true)['afirmaciones'][5],$sources['C'],[]));
    checkD4('VR-8 registro persistente por rechazo',(int)one('SELECT COUNT(*) n FROM descarte')['n']>=7);
    $calls=0;$ex=new Dia4\Extractor(function()use(&$calls){$calls++;return '{';});
    try{$ex->extract($sources['A']);}catch(DomainException){}checkD4('VR-1 exactamente dos intentos ante JSON inválido',$calls===2);
    $calls=0;$ex=new Dia4\Extractor(function()use(&$calls){$calls++;return json_encode(fixtureD4('A'));});$ex->extract($sources['A']);checkD4('Sin reintento cuando esquema válido',$calls===1);
    checkD4('Toda extracción DEMO conserva código y flag',(int)one("SELECT COUNT(*) n FROM afirmacion WHERE motivo_version LIKE 'Extractor Día 4%' AND (es_demo<>1 OR codigo NOT LIKE 'DEMO-%')")['n']===0);
    $dir=__DIR__.'/resultados-locales';if(!is_dir($dir))mkdir($dir);
    file_put_contents($dir.'/dia4.json',json_encode(['fecha'=>date(DATE_ATOM),'tipo'=>'Pruebas controladas del código; no llamadas reales a Gemini','fallos'=>$fail,'checks'=>$checks],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));
}catch(Throwable $e){checkD4('Ejecución completa',false,$e->getMessage());}
finally {if(preg_match('/^preverix_test_d4_[0-9_]+[a-f0-9]+$/D',$name))$admin->exec('DROP DATABASE `'.$name.'`');}
echo count($checks).' comprobaciones; '.$fail." fallos.\n";exit($fail?1:0);
