<?php
/** Ejecuta A, B, C y A otra vez con API real. No usa fixtures. */
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';require __DIR__.'/../app/dia4/Service.php';
$env=Dia4\Environment::load();$provider=$env['AI_PROVIDER']??'gemini';
if(trim($env[$provider==='groq'?'GROQ_API_KEY':'GEMINI_API_KEY']??'')===''){fwrite(STDERR,"Falta la clave del proveedor en .env. No se ejecutó ninguna prueba de IA.\n");exit(2);}
$texts=json_decode(file_get_contents(__DIR__.'/../tests/textos-dia4.json'),true,64,JSON_THROW_ON_ERROR);
$ids=[];foreach($texts as $l=>$f)$ids[$l]=Dia4\Service::register($f);
$report=['fecha'=>date(DATE_ATOM),'proveedor'=>$provider,'tipo'=>'API real, sin respuestas precargadas','pruebas'=>[]];
try {
    foreach(['A','B','C','A'] as $index=>$letter){
        $run=Dia4\Service::run($ids[$letter]);$r=one('SELECT * FROM extraccion WHERE id=?',[$run]);
        $report['pruebas'][]=['prueba'=>'E'.($index+1),'texto'=>$letter,'ejecucion'=>$run,'propuestas'=>(int)$r['propuestas'],'aceptadas'=>(int)$r['aceptadas'],'descartadas'=>(int)$r['descartadas'],'duplicadas'=>(int)$r['duplicadas'],'respuesta'=>json_decode($r['respuesta_json'],true),'descartes'=>query('SELECT regla,motivo,propuesta_json FROM descarte WHERE extraccion_id=?',[$run])];
        echo 'E'.($index+1).' · '.$letter.' · ejecución #'.$run.' · propuestas '.$r['propuestas'].' · aceptadas '.$r['aceptadas'].' · descartadas '.$r['descartadas'].' · duplicadas '.$r['duplicadas']."\n";
    }
    $dir=__DIR__.'/../tests/resultados-locales';if(!is_dir($dir))mkdir($dir);
    file_put_contents($dir.'/ia-real-dia4.json',json_encode($report,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    echo "Respuestas reales guardadas localmente. Revisar semántica y resultados en la pantalla antes de declarar E1–E4 logradas.\n";
}catch(Throwable $e){fwrite(STDERR,$e->getMessage()."\n");exit(1);}
