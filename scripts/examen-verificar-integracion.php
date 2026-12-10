<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/examen/Manual0061.php';
require_once __DIR__.'/../app/dia5/Tools.php';
$before=one('SELECT (SELECT COUNT(*) FROM fuente) f,(SELECT COUNT(*) FROM afirmacion) a,(SELECT COUNT(*) FROM persona) p,(SELECT COUNT(*) FROM vinculo) v');
$r=Examen\Manual0061::register();
$after=one('SELECT (SELECT COUNT(*) FROM fuente) f,(SELECT COUNT(*) FROM afirmacion) a,(SELECT COUNT(*) FROM persona) p,(SELECT COUNT(*) FROM vinculo) v');
$vac=one('SELECT es_vacante FROM cargo WHERE id=?',[$r['cargo_vacante']]);
$current=Dia5\Tools::buscarCargos(db());$historic=one("SELECT * FROM vinculo WHERE codigo='DEMO-V-EXF-0061-O2'");
$old=one('SELECT codigo FROM cargo WHERE id=?',[$historic['cargo_id']]);
$oldTool=array_values(array_filter($current['cargos'],fn($c)=>$c['codigo']===$old['codigo']))[0]??[];
$checks=[
 'registro_manual_idempotente'=>$before===$after,
 'O1_es_vacante'=>(int)$vac['es_vacante']===1,
 'O1_sin_titular'=>!one('SELECT id FROM vinculo WHERE cargo_id=?',[$r['cargo_vacante']]),
 'O2_fin_anual_sin_inventar_fecha'=>(int)$historic['fin_anio']===2024&&$historic['fecha_fin']===null,
 'O2_no_titular_actual_en_herramienta'=>($oldTool['sin_titular']??false)===true&&($oldTool['titular_codigo']??null)===null,
 'O3_sugerido'=>one("SELECT estado_evidencia FROM afirmacion WHERE codigo='DEMO-AF-EXF-0061-O3'")['estado_evidencia']==='Sugerido por PREVERIX',
 'O4_persona_sin_cargo'=>!one('SELECT id FROM vinculo WHERE persona_id=?',[$r['persona11']]),
 'consulta_hoy_sin_fecha_dato'=>one("SELECT fecha_consulta,fecha_dato FROM fuente WHERE codigo='DEMO-F-EXF-0061'")===['fecha_consulta'=>date('Y-m-d'),'fecha_dato'=>null],
];
$out=['codigo'=>'EXF-0061','fecha'=>date(DATE_ATOM),'usuario'=>one('SELECT CURRENT_USER() usuario')['usuario'],'checks'=>$checks,'fallos'=>count(array_filter($checks,fn($v)=>!$v))];
file_put_contents(__DIR__.'/../docs/examen-final/integracion.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
echo json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE),"\n";exit($out['fallos']?1:0);
