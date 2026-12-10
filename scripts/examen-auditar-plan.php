<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/dia5/PlanValidator.php';
require_once __DIR__.'/../app/dia5/Auditor.php';
$dir=__DIR__.'/../docs/examen-final';
$raw=file_get_contents($dir.'/plan_r01.json');
$plan=Dia5\PlanValidator::validate($raw,db());
$audit=Dia5\Auditor::auditar(db(),1);
$out=['codigo'=>'EXF-0061','fecha'=>date(DATE_ATOM),'contrato_php'=>'válido; la validación estructural no equivale a aprobación comercial','pasos'=>[]];
foreach($plan['plan_r01'] as $step) {
 $rows=[];foreach($step['afirmaciones_citadas'] as $code)$rows[]=one('SELECT codigo,atributo,valor,estado_evidencia,vigencia,es_demo,es_historico,fecha_dato,texto_literal FROM afirmacion WHERE codigo=?',[$code]);
 $out['pasos'][]=['paso'=>$step['paso'],'confianza'=>$step['confianza'],'es_verificacion'=>$step['es_verificacion'],'simulado'=>$step['simulado'],'cargo_o_canal'=>$step['cargo_o_canal'],'citas'=>$rows,'todos_estados_coinciden'=>count(array_filter($rows,fn($r)=>$r['estado_evidencia']!==$step['confianza']))===0];
}
$actual=array_column($audit['vacios'],'celda');$listed=[];
foreach($plan['vacios_que_limitan_el_plan'] as $v){preg_match_all('/M-[0-9]{2}/',$v,$m);$listed=array_merge($listed,$m[0]);}
sort($actual);sort($listed);
$out['vacios_auditor']=$actual;$out['vacios_plan']=$listed;$out['coinciden_vacios']=$actual===$listed;
$out['afirmaciones_manuales']=query("SELECT a.*,f.codigo fuente_codigo FROM afirmacion a JOIN fuente f ON f.id=a.fuente_id WHERE a.codigo LIKE 'DEMO-AF-EXF-0061-%' ORDER BY a.codigo");
$out['vinculo_historico']=one("SELECT * FROM vinculo WHERE codigo='DEMO-V-EXF-0061-O2'");
file_put_contents($dir.'/auditoria_plan.json',json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
echo 'EXF-0061: '.count($out['pasos']).' pasos con citas reales; vacíos coinciden: '.($out['coinciden_vacios']?'sí':'no').". Revisar semántica en respuestas.md.\n";
