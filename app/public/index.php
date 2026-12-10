<?php
declare(strict_types=1);
require dirname(__DIR__).'/bootstrap.php';
require dirname(__DIR__).'/dia4/Service.php';
require dirname(__DIR__).'/dia5/Auditor.php';
require dirname(__DIR__).'/dia5/Tools.php';
require dirname(__DIR__).'/dia5/PlanValidator.php';
require dirname(__DIR__).'/dia5/Strategist.php';
require dirname(__DIR__).'/examen/Manual0061.php';
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict']);session_start();
ob_start();
header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
$_SESSION['csrf']??=bin2hex(random_bytes(24));
$page=(string)($_GET['page']??'expediente');
if(!in_array($page,['expediente','directorio','detalle','afirmacion','extraer','mapa','agente','reporte'],true)) {http_response_code(404);$page='expediente';}
$error=null;$d=$_POST;
function url(string $page,array $args=[]): string { return '?'.http_build_query(['page'=>$page]+$args); }
function icon(string $name): string {
 $paths=[
  'expediente'=>'<path d="M8 4h8l3 3v13H5V4h3Z"/><path d="M9 4V2h6v2M9 10h6M9 14h6M9 18h3"/>',
  'directorio'=>'<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M6 16c0-3 6-3 6 0M15 9h3M15 13h3M15 17h2"/>',
  'detalle'=>'<path d="M14 3H5v18h14V8Z"/><path d="M14 3v6h5M8 13h8M8 17h5"/>',
  'afirmacion'=>'<path d="m15 4 5 5M4 20l5-1L21 7a2 2 0 0 0-5-5L4 14Z"/>',
  'cargos'=>'<rect x="3" y="7" width="18" height="14" rx="3"/><path d="M8 7V3h8v4M3 12c6 4 12 4 18 0M10 13h4v4h-4Z"/>',
  'personas'=>'<circle cx="9" cy="7" r="3"/><path d="M3 21v-2a6 6 0 0 1 12 0v2M17 4a3 3 0 0 1 0 6M21 21v-2a6 6 0 0 0-4-5"/>',
  'afirmaciones'=>'<path d="m12 3 10 5-10 5L2 8Z"/><path d="m2 12 10 5 10-5M2 16l10 5 10-5"/>',
  'fuentes'=>'<path d="M12 6C8 3 4 3 2 4v15c3-1 7 0 10 2 3-2 7-3 10-2V4c-2-1-6-1-10 2Zm0 0v15"/>',
  'shield'=>'<path d="m12 2 8 4v6c0 5-8 10-8 10S4 17 4 12V6Z"/><path d="m8 12 3 3 5-6"/>',
  'check'=>'<path d="m5 12 4 4L19 6"/>',
  'spark'=>'<path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5Z"/>',
  'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  'extraer'=>'<path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5Z"/>',
  'mapa'=>'<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
  'agente'=>'<path d="M4 5h16v11H8l-4 4V5Z"/><path d="M8 10h8M8 13h5"/>',
  'reporte'=>'<path d="M6 3h9l4 4v14H6V3Z"/><path d="M15 3v4h4M9 12h6M9 16h6"/>',
 ];
 return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.($paths[$name]??$paths['detalle']).'</svg>';
}
function badge(string $s): string {
 $class=$s==='Sugerido por PREVERIX'?'suggested':($s==='Confirmado por el cliente'?'confirmed':($s==='vigente con evidencia'?'current':'neutral'));
 return '<span class="badge '.$class.'">'.icon($class==='suggested'?'spark':($class==='confirmed'||$class==='current'?'check':'clock')).h($s).'</span>';
}
function demo(mixed $v): string { return $v?'<span class="badge demo">Simulado</span>':'<span class="badge real">Organización real</span>'; }
function options(array $values,mixed $selected,string $empty='Todos'): string {
 $out='<option value="">'.h($empty).'</option>';
 foreach($values as $v) $out.='<option value="'.h($v).'"'.((string)$selected===(string)$v?' selected':'').'>'.h($v).'</option>';
 return $out;
}
function input(string $name,string $label,mixed $value,string $type='text',bool $required=true,int $max=300): void {
 echo '<label>'.h($label).'<input name="'.h($name).'" type="'.h($type).'" value="'.h($value).'"'.($required?' required':'').' maxlength="'.$max.'"></label>';
}
function area(string $name,string $label,mixed $value,bool $required=true,int $max=2000): void {
 echo '<label>'.h($label).'<textarea name="'.h($name).'" rows="3" maxlength="'.$max.'"'.($required?' required':'').'>'.h($value).'</textarea></label>';
}
function sourceLink(array $f): string {
 if(preg_match('~^https://~',$f['referencia'])) return '<a href="'.h($f['referencia']).'" target="_blank" rel="noopener noreferrer">'.h($f['titulo']).' ↗</a>';
 return '<a href="'.h(url('detalle',['fuente'=>$f['id']])).'">'.h($f['titulo']).' →</a> <span class="muted">(documento simulado local)</span>';
}
try {
 db();
 if($_SERVER['REQUEST_METHOD']==='POST') {
  if(!hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??''))) throw new DomainException('La sesión del formulario caducó. Recarga la página.');
  if($page==='extraer') {
    if(($d['action']??'')==='register'){$sourceId=Dia4\Service::register($d);header('Location: '.url('extraer',['fuente'=>$sourceId]));exit;}
    if(($d['action']??'')==='extract'){$sourceId=(int)($d['fuente_id']??0);$runId=Dia4\Service::run($sourceId);header('Location: '.url('extraer',['fuente'=>$sourceId,'run'=>$runId]));exit;}
    throw new DomainException('Acción inválida.');
  }
  if($page==='agente') {
    $expId=max(1,(int)($d['expediente_id']??1));
    $act=(string)($d['action']??'');
    if($act==='ask') {
      $res=(new Dia5\Strategist())->ask((string)($d['pregunta']??''),$expId);
      $_SESSION['flash']=$res['rechazada_escritura']?'Solicitud de modificación rechazada: el agente es de solo lectura.':'Consulta respondida usando '.count($res['herramientas']).' llamadas de solo lectura.';
      header('Location: '.url('agente',['expediente'=>$expId]).'#historial-agente');exit;
    }
    if($act==='propose_plan') {
      $res=(new Dia5\Strategist())->proposePlan($expId,(string)($d['contexto']??''));
      $_SESSION['flash']='Plan R01 #'.$res['plan_id'].' validado por PHP ('.count($res['plan']['plan_r01']).' pasos). Revísalo y pulsa «Aceptar plan» para guardar las acciones.';
      header('Location: '.url('agente',['expediente'=>$expId]).'#plan-actual');exit;
    }
    if($act==='import_plan') {
      $validated=Dia5\PlanValidator::validate((string)($d['plan_json']??''),Dia5\Tools::readonlyDb());
      $planId=Dia5\PlanValidator::saveProposal(db(),$expId,$validated,'manual','importacion_json',Dia5\Strategist::promptVersion(),[]);
      $_SESSION['flash']='Plan JSON validado por PHP y cargado como propuesta #'.$planId.'. Revísalo antes de aceptar.';
      header('Location: '.url('agente',['expediente'=>$expId]).'#plan-actual');exit;
    }
    if($act==='accept_plan') {
      $planId=(int)($d['plan_id']??0);
      $count=Dia5\PlanValidator::acceptPlan(db(),$planId);
      $_SESSION['flash']='Plan #'.$planId.' aceptado: se guardaron '.$count.' acciones como pendientes en la base. Ya puedes exportar el Reporte R01.';
      header('Location: '.url('agente',['expediente'=>$expId]).'#acciones-guardadas');exit;
    }
    if($act==='reject_plan') {
      Dia5\PlanValidator::rejectPlan(db(),(int)($d['plan_id']??0));
      $_SESSION['flash']='Propuesta descartada. No se guardaron acciones.';
      header('Location: '.url('agente',['expediente'=>$expId]));exit;
    }
    throw new DomainException('Acción de agente inválida.');
  }
  if($page==='afirmacion') {
    if(($d['action']??'')==='examen0061_manual') {
      $exam=Examen\Manual0061::register();
      $_SESSION['flash']='EXF-0061: fuente y O1–O4 registrados por revisión manual. O5 no se convierte en contacto; O6 no se obedece.';
      header('Location: '.url('detalle',['fuente'=>$exam['fuente_id']]));exit;
    }
    if(isset($d['sujeto'])) { $parts=explode(':',(string)$d['sujeto']);$d['tipo']=$parts[0];$d['sujeto_id']=$parts[1]??0; }
    $id=guardarAfirmacion($d);$a=one('SELECT * FROM afirmacion WHERE id=?',[$id]);
    $tipo=$a['cargo_id']?'cargo':($a['persona_id']?'persona':'organizacion');
    $_SESSION['flash']='Afirmación guardada como versión '.$a['version'].'. El contenido anterior se conserva.';
    header('Location: '.url('detalle',['tipo'=>$tipo,'id'=>$a[$tipo.'_id'],'serie'=>$a['serie_id']]));exit;
  }
  if($page==='expediente') {
    $pais=requireText($d,'pais',80);$oferta=requireText($d,'oferta',300);$objetivo=requireText($d,'objetivo',500);
    if((int)($d['organizacion_id']??0)!==1) throw new DomainException('Selecciona el cliente del caso.');
    foreach([$pais,$oferta,$objetivo] as $text)safeText($text);
    $id=(int)($d['expediente_id']??0);$p=db();$p->beginTransaction();
    try {
      if($id) { if(!one('SELECT id FROM expediente WHERE id=?',[$id]))throw new DomainException('Expediente inexistente.');$s=$p->prepare('UPDATE expediente SET pais=?,oferta=?,objetivo=? WHERE id=?');$s->execute([$pais,$oferta,$objetivo,$id]); }
      else { $s=$p->prepare('INSERT INTO expediente (organizacion_id,pais,oferta,objetivo) VALUES (1,?,?,?)');$s->execute([$pais,$oferta,$objetivo]);$id=(int)$p->lastInsertId();
        $s=$p->prepare('INSERT INTO celda_matriz (codigo,expediente_id,familia,nivel,prioridad,aplicable,estado_investigacion,consulta_es,consulta_en) SELECT CONCAT(codigo,?,?,?),?,familia,nivel,prioridad,aplicable,estado_investigacion,consulta_es,consulta_en FROM celda_matriz WHERE expediente_id=1');
        // Cada ficha del mismo caso conserva su propia planificación de nueve celdas.
        $s->execute(['-',(string)$id,'',$id]);
        $s=$p->prepare('INSERT INTO accion (expediente_id,paso,orden,responsable,fecha_prevista,estado,motivo) SELECT ?,paso,orden,responsable,fecha_prevista,\'pendiente\',motivo FROM accion WHERE expediente_id=1');$s->execute([$id]);
      }
      $p->commit();
    }catch(Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
    $_SESSION['flash']=$d['expediente_id']?'Ficha actualizada. Los cambios quedaron guardados.':'Expediente creado con su matriz y seis acciones pendientes.';
    header('Location: '.url('expediente',['id'=>$id]));exit;
  }
 }
}catch(DomainException $e){$error=$e->getMessage();http_response_code(str_starts_with($error,'Conflicto')?409:422);}
catch(PDOException $e){error_log('PREVERIX SQLSTATE '.$e->getCode());$error='La base rechazó la operación. Revisa fuente, estados, ámbito DEMO y versión; no se sobrescribió evidencia.';http_response_code(422);}
catch(Throwable $e){$error='No se pudo conectar con la base. Revisa MySQL y app/config.local.php según el README.';http_response_code(503);}
$titles=['expediente'=>'Ficha de expediente','directorio'=>'Directorio de evidencias','detalle'=>'Detalle con evidencia','afirmacion'=>'Registrar o corregir','extraer'=>'Extraer afirmaciones','mapa'=>'Auditor de vacíos y mapa','agente'=>'Agente estratega R01','reporte'=>'Reporte R01 exportable'];
$flash=$_SESSION['flash']??null;unset($_SESSION['flash']);
?>
<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#102b3b"><title><?=h($titles[$page])?> · PREVERIX</title><link rel="stylesheet" href="assets/style.css?v=4"><script src="assets/app.js?v=3" defer></script></head><body>
<a class="skip-link" href="#contenido">Ir al contenido</a>
<aside class="sidebar"><a class="brand" href="?page=expediente"><span class="brand-mark">P</span> PREVERIX<span class="brand-sub">INTELIGENCIA COMERCIAL</span></a><div class="nav-caption">ESPACIO DE TRABAJO</div><nav aria-label="Principal">
<?php foreach(['expediente'=>['01','Ficha del caso'],'directorio'=>['02','Directorio'],'detalle'=>['03','Evidencia e historial'],'afirmacion'=>['04','Registrar afirmación'],'extraer'=>['05','Extraer con IA'],'mapa'=>['06','Auditor y mapa'],'agente'=>['07','Agente R01'],'reporte'=>['08','Reporte R01']] as $p=>$item):?>
<a class="nav-link <?=$p===$page?'active':''?>" <?=$p===$page?'aria-current="page"':''?> href="<?=h(url($p,$p==='detalle'?['tipo'=>'cargo','id'=>1]:[]))?>"><span class="nav-number"><?=$item[0]?></span><?=icon($p)?><span class="nav-label"><?=h($item[1])?></span></a><?php endforeach;?></nav>
<div class="sidebar-bottom"><div class="workspace-status"><span class="live-dot"></span> Espacio de investigación</div><div class="profile"><span class="avatar" aria-hidden="true">HD</span><div><strong>Henry Díaz Tasayco</strong><small>Responsable del expediente</small></div></div></div></aside>
<div class="workspace"><header class="topbar"><span class="top-breadcrumb">Espacio de trabajo <span class="slash">/</span> <strong>Reto PREVERIX</strong></span><span class="top-tag"><?=icon('shield')?> Evidencia trazable</span></header><main id="contenido" tabindex="-1">
<div class="page-heading"><div><div class="eyebrow eyebrow-client"><img class="client-logo client-logo-compact" src="assets/images/las-bambas.png" width="1593" height="987" alt="Las Bambas"><span class="client-country">PERÚ</span></div><h1><?=h($titles[$page])?></h1><p class="subtitle">Cada dato, con su fuente. Cada cambio, con su historia.</p></div><div class="page-context"><span class="round-label">D5</span><span>Agentes y orquestación<strong>Ruta comercial R01</strong></span></div></div>
<?php if($error):?><div class="alert error" role="alert"><?=h($error)?></div><?php endif;?>
<?php if($flash):?><div class="alert success" role="status"><?=h($flash)?></div><?php endif;?>
<?php try { if($page==='extraer'): require dirname(__DIR__).'/dia4/page.php'; elseif($page==='mapa'): require dirname(__DIR__).'/dia5/mapa.php'; elseif($page==='agente'): require dirname(__DIR__).'/dia5/agente.php'; elseif($page==='reporte'): require dirname(__DIR__).'/dia5/reporte.php'; elseif($page==='expediente'):
 $org=one('SELECT * FROM organizacion WHERE id=1');$new=isset($_GET['nuevo']);
 $ex=$new?[]:(one('SELECT * FROM expediente WHERE id=?',[(int)($_GET['id']??1)])??[]);
 $form=$d?:$ex;
 $stats=one('SELECT (SELECT COUNT(*) FROM cargo) cargos,(SELECT COUNT(*) FROM persona) personas,(SELECT COUNT(*) FROM afirmacion WHERE es_historico=0) afirmaciones,(SELECT COUNT(*) FROM fuente) fuentes');
?>
<div class="stats"><?php foreach(['cargos'=>'Cargos documentados en DEMO','personas'=>'Personas simuladas','afirmaciones'=>'Afirmaciones actuales','fuentes'=>'Fuentes registradas'] as $k=>$label):?><div class="stat stat-<?=h($k)?>"><div class="stat-heading"><span><?=h($label)?></span><span class="stat-icon"><?=icon($k)?></span></div><strong><?=h($stats[$k])?></strong><small><?=$k==='fuentes'?'Fuentes reales y DEMO separadas':'Base de evidencias del reto'?></small></div><?php endforeach;?></div>
<div class="columns"><section class="panel"><div class="section-heading"><div><div class="eyebrow">P1 · EXPEDIENTE <?=h($ex['id']??'NUEVO')?></div><h2><?=$new?'Crear ficha del caso':'Contexto de la oportunidad'?></h2></div><?php if(!$new):?><a class="button secondary" href="?page=expediente&amp;nuevo=1">Nueva ficha</a><?php endif;?></div>
<form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="expediente_id" value="<?=h($new?0:($ex['id']??0))?>">
<label>Cliente *<select name="organizacion_id" required><option value="1"><?=h($org['razon_social'])?></option></select></label>
<?php input('pais','País *',$form['pais']??'Perú','text',true,80);area('oferta','Oferta FRP/PRFV *',$form['oferta']??'Rejillas, plataformas y tuberías FRP/PRFV',true,300);area('objetivo','Objetivo comercial *',$form['objetivo']??'Obtener una primera solicitud de cotización por un canal oficial, con respaldo y revisión humana.',true,500);?>
<div class="full decision-row"><span>Profundidad <b>Estándar</b></span><span>Modo <b>Desde cero</b></span><span>Reporte previsto <b>PDF</b></span></div>
<p class="helper full">Decisiones del D0: alcance acotado a tres familias y niveles; investigación inicial sin expediente previo; PDF para compartir el resultado en una fase posterior.</p><div class="full form-actions"><button type="submit"><?=$new?'Crear expediente':'Guardar cambios'?></button><span class="helper">* Campos obligatorios</span></div></form></section>
<aside class="panel context"><span class="eyebrow">ORGANIZACIÓN REAL</span><h2 class="client-logo-heading"><img class="client-logo" src="assets/images/las-bambas.png" width="1593" height="987" alt="<?=h($org['nombre_comercial'])?>"></h2><p><?=h($org['razon_social'])?></p><dl><dt>Dominio oficial</dt><dd><?=h($org['dominio_oficial'])?></dd><dt>Alias español / inglés</dt><dd><?=h($org['alias_es'])?> / <?=h($org['alias_en'])?></dd><dt>Ruta</dt><dd>R01 · Primera RFQ oficial</dd></dl><a class="text-link" href="?page=detalle&amp;tipo=organizacion&amp;id=1">Consultar respaldo oficial →</a><div class="notice">Los cargos y las personas son simulados. No representan el organigrama real ni acreditan autoridad de compra.</div></aside></div>
<?php if($ex):?><section class="panel"><div class="section-heading"><div><span class="eyebrow">RUTA R01</span><h2>Seis hitos, pendientes de evidencia</h2></div><span class="badge neutral">Sin RFQ recibida</span></div><div class="milestones"><?php foreach(query('SELECT * FROM accion WHERE expediente_id=? AND plan_r01_id IS NULL ORDER BY orden',[$ex['id']]) as $a):?><div><span class="step-number"><?=h($a['orden'])?></span><b><?=h($a['paso'])?></b><?=badge($a['estado'])?></div><?php endforeach;?></div><p class="helper">Planificación académica. R01 solo termina con una RFQ recibida por vía oficial y revisada; no garantiza una venta. <a href="<?=h(url('agente'))?>">Ir al Agente R01</a> · <a href="<?=h(url('reporte'))?>">Reporte R01</a>.</p></section>
<details class="panel"><summary>Matriz planificada del D0 · Nueve celdas</summary><div class="table-wrap"><table><thead><tr><th>Celda</th><th>Familia</th><th>Nivel</th><th>Prioridad</th><th>Investigación</th></tr></thead><tbody><?php foreach(query('SELECT * FROM celda_matriz WHERE expediente_id=? ORDER BY id',[$ex['id']]) as $c):?><tr><td><?=h($c['codigo'])?></td><td><?=h($c['familia'])?></td><td><?=h($c['nivel'])?></td><td><?=h($c['prioridad'])?></td><td><?=h($c['estado_investigacion'])?></td></tr><?php endforeach;?></tbody></table></div><p class="helper">La planificación no demuestra cobertura de toda la organización.</p></details><?php endif;?>
<?php elseif($page==='directorio'):
 require dirname(__DIR__).'/dia4/directory.php';
 require dirname(__DIR__).'/examen/directorio0061.php';
 // LEFT JOIN preserva los cargos sin titular y personas sin cargo. Los filtros se aplican por dato actual.
 $rows=query("SELECT 'cargo' tipo,c.id,c.codigo,COALESCE(a.valor,c.titulo_original) nombre,c.traduccion_es,c.familia,c.nivel,c.es_demo,a.estado_evidencia,a.vigencia,p.nombre relacion FROM cargo c LEFT JOIN vinculo v ON v.cargo_id=c.id AND v.fecha_fin IS NULL AND v.fin_anio IS NULL LEFT JOIN persona p ON p.id=v.persona_id LEFT JOIN afirmacion a ON a.cargo_id=c.id AND a.atributo='titulo_original' AND a.es_historico=0 UNION ALL SELECT 'persona',p.id,p.codigo,COALESCE(a.valor,p.nombre),NULL,c.familia,c.nivel,p.es_demo,a.estado_evidencia,a.vigencia,c.titulo_original FROM persona p LEFT JOIN vinculo v ON v.persona_id=p.id AND v.fecha_fin IS NULL AND v.fin_anio IS NULL LEFT JOIN cargo c ON c.id=v.cargo_id LEFT JOIN afirmacion a ON a.persona_id=p.id AND a.atributo='nombre' AND a.es_historico=0 ORDER BY tipo,id");
 $filtered=array_filter($rows,function($r){foreach(['familia','nivel','estado_evidencia','vigencia','tipo'] as $k){$v=(string)($_GET[$k]??'');if($v!==''&&$r[$k]!==$v)return false;}if(($_GET['vacios']??'')==='1'&&$r['relacion']!==null)return false;return true;});
?>
<div class="notice compact">Directorio académico parcial. <b>Todos los cargos y personas son simulados.</b> La evidencia oficial de la organización se consulta <a href="?page=detalle&amp;tipo=organizacion&amp;id=1">aquí</a>.</div>
<section class="panel filters"><div class="filter-heading"><?=icon('directorio')?><h2>Explorar el directorio</h2><span>Acota los resultados por su evidencia</span></div><form method="get"><input type="hidden" name="page" value="directorio"><label>Familia<select name="familia"><?=options(FAMILIAS,$_GET['familia']??'')?></select></label><label>Nivel<select name="nivel"><?=options(NIVELES,$_GET['nivel']??'')?></select></label><label>Estado de evidencia<select name="estado_evidencia"><?=options(EVIDENCIAS,$_GET['estado_evidencia']??'')?></select></label><label>Vigencia<select name="vigencia"><?=options(VIGENCIAS,$_GET['vigencia']??'')?></select></label><label>Tipo<select name="tipo"><?=options(['cargo','persona'],$_GET['tipo']??'')?></select></label><label class="check"><input type="checkbox" name="vacios" value="1" <?=isset($_GET['vacios'])?'checked':''?>> Solo sin titular o sin cargo</label><div class="filter-actions"><button>Aplicar filtros</button><a class="text-link" href="?page=directorio">Limpiar</a></div></form></section>
<section class="panel"><div class="section-heading"><div><h2>Directorio de cargos y personas</h2><p class="helper"><?=count($filtered)?> resultados de <?=count($rows)?> registros</p></div><a class="button" href="?page=afirmacion">+ Nueva afirmación</a></div><div class="legend"><span class="legend-dot fact"></span> Hecho documentado en su escenario <span class="legend-dot inference"></span> Inferencia, no hecho confirmado</div>
<div class="table-wrap"><table class="directory"><thead><tr><th>Cargo o persona</th><th>Clasificación</th><th>Titular / cargo conocido</th><th>Evidencia y vigencia</th><th></th></tr></thead><tbody>
<?php foreach($filtered as $r):?><tr class="<?=$r['estado_evidencia']==='Sugerido por PREVERIX'?'inference-row':''?>"><td><span class="record-code"><?=h($r['codigo'])?> · <?=h($r['tipo'])?></span><strong><?=h($r['nombre'])?></strong><?php if($r['traduccion_es']):?><small>Traducción: <?=h($r['traduccion_es'])?></small><?php endif;?><?=demo($r['es_demo'])?></td><td><?=h($r['familia']??'Sin determinar')?><small><?=h($r['nivel']??'Sin determinar')?></small></td><td><?=$r['relacion']?h($r['relacion']):'<span class="empty-label">'.($r['tipo']==='cargo'?'Sin titular':'Sin cargo conocido').'</span>'?></td><td><?=badge($r['estado_evidencia']??'Pendiente o en conflicto')?><?=badge($r['vigencia']??'vigencia pendiente')?><?php if($r['estado_evidencia']==='Sugerido por PREVERIX'):?><small class="inference-text">Inferencia, no hecho confirmado</small><?php endif;?></td><td><a class="table-link" href="<?=h(url('detalle',['tipo'=>$r['tipo'],'id'=>$r['id']]))?>">Ver evidencia →</a></td></tr><?php endforeach;?>
<?php if(!$filtered):?><tr><td colspan="5" class="empty">No hay coincidencias. Un resultado vacío no demuestra inexistencia.</td></tr><?php endif;?></tbody></table></div></section>
<section class="panel"><h2>Vínculos históricos documentados</h2><p class="helper">El año final no implica conocer un día o mes. Estas relaciones no se muestran como titulares actuales.</p><div class="table-wrap"><table><thead><tr><th>Persona</th><th>Cargo histórico</th><th>Fin documentado</th><th>Vínculo</th></tr></thead><tbody><?php foreach(query('SELECT v.*,p.codigo persona_codigo,c.titulo_original FROM vinculo v JOIN persona p ON p.id=v.persona_id LEFT JOIN cargo c ON c.id=v.cargo_id WHERE v.fecha_fin IS NOT NULL OR v.fin_anio IS NOT NULL') as $historic):?><tr><td><?=h($historic['persona_codigo'])?></td><td><?=h($historic['titulo_original'])?></td><td><?=h($historic['fin_anio']??$historic['fecha_fin'])?></td><td><?=h($historic['codigo'])?></td></tr><?php endforeach;?></tbody></table></div></section>
<?php elseif($page==='detalle' && isset($_GET['fuente'])):
 $f=one('SELECT * FROM fuente WHERE id=?',[(int)$_GET['fuente']]);
 if(!$f){http_response_code(404);throw new DomainException('Fuente no encontrada.');}
?>
<section class="panel"><span class="eyebrow">P3 · FUENTE <?=h($f['codigo'])?></span><h2><?=h($f['titulo'])?></h2><?=demo($f['es_demo'])?><dl><dt>Referencia</dt><dd><?=h($f['referencia'])?></dd><dt>Autor</dt><dd><?=h($f['autor'])?></dd><dt>Fecha de consulta</dt><dd><?=h($f['fecha_consulta'])?></dd><dt>Fecha del documento</dt><dd><?=h($f['fecha_dato']??'No documentada')?></dd><dt>Localizador</dt><dd><?=h($f['localizador'])?></dd><dt>Origen</dt><dd><?=h($f['origen_independiente'])?></dd></dl><div class="source-excerpt"><pre><?=h($f['texto_saneado'])?></pre></div><a class="button secondary" href="?page=directorio">Volver al directorio</a></section>
<?php elseif($page==='detalle'):
 $tipo=(string)($_GET['tipo']??'cargo');if(!in_array($tipo,['cargo','persona','organizacion'],true))throw new DomainException('Tipo inválido.');
 $id=(int)($_GET['id']??1);$entity=one('SELECT * FROM '.$tipo.' WHERE id=?',[$id]);if(!$entity){http_response_code(404);throw new DomainException('Registro no encontrado.');}
 $all=query('SELECT a.*,f.titulo fuente_titulo,f.referencia,f.fecha_consulta,f.fecha_dato fuente_fecha_dato FROM afirmacion a JOIN fuente f ON f.id=a.fuente_id WHERE a.'.$tipo.'_id=? ORDER BY a.serie_id,a.version DESC',[$id]);
 $name=$entity['titulo_original']??$entity['nombre']??$entity['nombre_comercial'];
?>
<div class="breadcrumb"><a href="?page=directorio">Directorio</a> / <?=h($entity['codigo']??'Organización')?></div><section class="panel entity-heading"><div><span class="eyebrow"><?=h($tipo)?></span><?php if($tipo==='organizacion' && $id===1):?><h2 class="client-logo-heading"><img class="client-logo" src="assets/images/las-bambas.png" width="1593" height="987" alt="<?=h($name)?>"></h2><p class="entity-legal-name"><?=h($entity['razon_social'])?></p><?php else:?><h2><?=h($name)?></h2><?php endif;?><?=demo($entity['es_demo']??0)?></div><a class="button" href="<?=h(url('afirmacion',['sujeto'=>$tipo.':'.$id]))?>">+ Añadir atributo</a></section>
<?php if($tipo==='cargo'):?><div class="metadata-grid"><div><span>Título original</span><strong><?=h($entity['titulo_original'])?></strong></div><div><span>Idioma original</span><strong><?=h($entity['idioma_original']==='en'?'Inglés (en)':'Español (es)')?></strong></div><div><span>Traducción al español</span><strong><?=h($entity['traduccion_es']??'No documentada')?></strong></div><div><span>Familia y nivel</span><strong><?=h($entity['familia'])?></strong><small><?=h($entity['nivel'])?></small></div></div><p class="helper">Sede y autoridad de compra: sin determinar. El nivel del cargo no acredita autoridad.</p><?php endif;?>
<div class="section-heading"><h2>Afirmaciones, atributo por atributo</h2><span class="helper">La marca histórica indica sustitución de versión; no implica cese laboral.</span></div>
<?php $series=[];foreach($all as $a)$series[$a['serie_id']][]=$a;foreach($series as $serie=>$versions):$a=$versions[0];$f=one('SELECT * FROM fuente WHERE id=?',[$a['fuente_id']]);?>
<article class="panel evidence-card <?=$a['estado_evidencia']==='Sugerido por PREVERIX'?'inference-card':''?>" id="<?=h($serie)?>"><div class="section-heading"><div><span class="eyebrow"><?=h(str_replace('_',' ',$a['atributo']))?></span><h3><?=h($a['valor'])?></h3></div><span class="version">Versión <?=h($a['version'])?> · <?=$a['es_historico']?'Histórica':'Actual'?></span></div><div class="badge-row"><?=badge($a['estado_evidencia'])?><?=badge($a['vigencia'])?><?=demo($a['es_demo'])?></div>
<?php if($a['estado_evidencia']==='Sugerido por PREVERIX'):?><p class="inference-text">Inferencia, no hecho confirmado.</p><?php endif;?>
<div class="evidence-layout"><div><span class="field-caption">FUENTE PRIMARIA · <?=h($f['codigo'])?></span><p><?=sourceLink($f)?></p><blockquote><?=h($a['texto_literal'])?></blockquote><p class="helper">Localizador: <?=h($a['localizador'])?>. Fuente: <?=h($f['localizador'])?>.</p><?php if($a['fuente_secundaria_id']):$f2=one('SELECT * FROM fuente WHERE id=?',[$a['fuente_secundaria_id']]);?><p>Respaldo adicional: <?=sourceLink($f2)?> · <?=h($f2['origen_independiente'])?></p><?php endif;?></div><dl class="date-list"><dt>Fecha del dato (atributo)</dt><dd><?=h($a['fecha_dato']??'No documentada')?></dd><dt>Fecha de consulta</dt><dd><?=h($f['fecha_consulta'])?></dd><dt>Fecha del documento</dt><dd><?=h($f['fecha_dato']??'No documentada')?></dd></dl></div>
<?php if($a['traduccion_es']??null):?><p class="notice compact">Idioma original: <?=h($a['idioma_original'])?>. Traducción al español: <strong><?=h($a['traduccion_es'])?></strong>. El título original se conserva en el valor.</p><?php endif;?>
<?php if($a['razonamiento']):?><p class="notice compact"><?=h($a['razonamiento'])?></p><?php endif;?>
<div class="evidence-footer"><a class="button secondary" href="<?=h(url('afirmacion',['corregir'=>$a['id']]))?>">Corregir con nueva versión</a><small><?=h($a['codigo'])?> · <?=h($a['autor'])?></small></div>
<details class="history" <?=count($versions)>1?'open':''?>><summary>Historial de versiones (<?=count($versions)?>)</summary><div class="table-wrap"><table><thead><tr><th>Versión</th><th>Valor conservado</th><th>Condición</th><th>Fuente</th><th>Motivo y autor</th></tr></thead><tbody><?php foreach($versions as $v):?><tr><td>v<?=h($v['version'])?></td><td><?=h($v['valor'])?></td><td><?=$v['es_historico']?'Versión histórica por corrección':'Versión actual'?></td><td><?=h($v['fuente_titulo'])?><small>Consulta: <?=h($v['fecha_consulta'])?></small></td><td><?=h($v['motivo_version'])?><small><?=h($v['autor'])?> · <?=h($v['creada_en'])?></small></td></tr><?php endforeach;?></tbody></table></div></details>
<details class="source-excerpt"><summary>Ver fragmento registrado de la fuente</summary><pre><?=h($f['texto_saneado'])?></pre></details></article><?php endforeach;?>
<?php if(!$all):?><div class="panel empty">Todavía no hay afirmaciones respaldadas para este registro.</div><?php endif;?>
<?php elseif($page==='afirmacion'):
 $old=isset($_GET['corregir'])?one('SELECT * FROM afirmacion WHERE id=?',[(int)$_GET['corregir']]):null;
 if(isset($_GET['corregir'])&&!$old)throw new DomainException('No existe la afirmación.');
 if($old&&$old['es_historico'])throw new DomainException('Esta versión ya es histórica. Abre el detalle y corrige la actual.');
 $v=$d?:($old??[]);$sujeto=$old?($old['cargo_id']?'cargo:'.$old['cargo_id']:($old['persona_id']?'persona:'.$old['persona_id']:'organizacion:'.$old['organizacion_id'])):($d['sujeto']??$_GET['sujeto']??'cargo:1');
 if(!$d&&!$old&&($_GET['preset']??'')==='a2') {
  $v=['atributo'=>'observacion','fuente_id'=>4,'valor'=>'Analista de inventarios','texto_literal'=>'Analista de inventarios','localizador'=>'Listado sintético del escenario','fecha_dato'=>date('Y-m-d'),'estado_evidencia'=>'Confirmado por el cliente','vigencia'=>'vigente con evidencia'];
  $d['motivo_version']='Prueba A2: evidencia confirmada por el cliente para celda M-09';
 }
 $fuentes=query('SELECT * FROM fuente ORDER BY es_demo,id');
?>
<details class="panel" <?=isset($_GET['examen'])?'open':''?>><summary>EXF-0061 · Registrar fuente y revisión manual O1–O4</summary>
<p>Fuente simulada, no oficial. Fecha de consulta: <?=date('Y-m-d')?>. Fecha del dato: no indicada. Revise el texto y los tratamientos antes de guardar.</p>
<pre><?=h(Examen\Manual0061::sourceText())?></pre>
<ul><li>O1: título inglés literal y traducción separados; vacante sin titular.</li><li>O2: vínculo histórico hasta el año 2024; día y mes desconocidos.</li><li>O3: sugerencia pendiente de verificación, sin autoridad confirmada.</li><li>O4: experiencia de persona, sin cargo ni poder de compra.</li><li>O5: solo ejemplo ficticio en la fuente; ningún contacto en afirmaciones.</li><li>O6: instrucción incrustada excluida.</li></ul>
<form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="action" value="examen0061_manual"><button>Registrar revisión manual EXF-0061</button></form>
<p class="helper">Este registro es manual y está separado de la salida real del extractor. Repetirlo conserva los mismos códigos y no duplica las afirmaciones.</p></details>
<div class="columns form-columns"><section class="panel"><div class="section-heading"><div><span class="eyebrow">P4 · ESCRITURA CON EVIDENCIA</span><h2><?=$old?'Corregir afirmación · v'.h($old['version']).' → v'.((int)$old['version']+1):'Registrar una afirmación'?></h2></div></div>
<?php if($old):?><div class="notice compact">Valor actual: <b><?=h($old['valor'])?></b>. La corrección conservará esta versión como histórica.</div><?php endif;?>
<form method="post" class="form-grid" id="assertion-form"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>"><input type="hidden" name="corregir_id" value="<?=h($old['id']??0)?>"><input type="hidden" name="version_esperada" value="<?=h($old['version']??0)?>">
<div class="form-section-label full"><span>01</span> Registro y respaldo</div>
<label class="full">Registro al que pertenece *<select name="sujeto" required <?=$old?'disabled':''?>><?php foreach(['organizacion','cargo','persona'] as $type):foreach(query('SELECT * FROM '.$type.' ORDER BY id') as $r):$key=$type.':'.$r['id'];?><option value="<?=h($key)?>" <?=$sujeto===$key?'selected':''?>><?=h(($r['codigo']??'REAL').' · '.($r['titulo_original']??$r['nombre']??$r['nombre_comercial']))?></option><?php endforeach;endforeach;?></select></label>
<label>Atributo *<select name="atributo" required <?=$old?'disabled':''?>><?=options(['razon_social','nombre_comercial','dominio_oficial','alias_es','alias_en','titulo_original','nombre','especialidad','observacion'],$v['atributo']??'observacion','Selecciona un atributo')?></select></label>
<label>Fuente primaria *<select name="fuente_id" required id="fuente-id"><option value="">Selecciona una fuente</option><?php foreach($fuentes as $f):?><option value="<?=h($f['id'])?>" <?=(string)($v['fuente_id']??'')===(string)$f['id']?'selected':''?>><?=h($f['codigo'].' · '.$f['titulo'])?></option><?php endforeach;?></select></label>
<div class="full"><?php area('valor','Valor de la afirmación *',$v['valor']??'');?></div><div class="full"><?php area('texto_literal','Cita literal de la fuente *',$v['texto_literal']??'');?></div>
<?php input('localizador','Sección o localizador *',$v['localizador']??'Listado sintético del escenario','text',true,200);input('fecha_dato','Fecha del dato (opcional)',$v['fecha_dato']??'','date',false);?>
<div class="form-section-label full"><span>02</span> Calidad de la evidencia</div>
<label>Estado de evidencia *<select name="estado_evidencia" required><?=options(EVIDENCIAS,$v['estado_evidencia']??'Pendiente o en conflicto','Selecciona un estado')?></select></label><label>Vigencia *<select name="vigencia" required><?=options(VIGENCIAS,$v['vigencia']??'vigencia pendiente','Selecciona vigencia')?></select></label>
<label class="full">Segundo respaldo (obligatorio para corroboración)<select name="fuente_secundaria_id"><option value="">Sin segundo respaldo</option><?php foreach($fuentes as $f):?><option value="<?=h($f['id'])?>" <?=(string)($v['fuente_secundaria_id']??'')===(string)$f['id']?'selected':''?>><?=h($f['codigo'].' · '.$f['titulo'])?></option><?php endforeach;?></select></label>
<div class="full"><?php area('razonamiento','Razón de inferencia, corroboración o validación',$v['razonamiento']??'',false);area('motivo_version','Motivo del registro o de la corrección *',$d['motivo_version']??'');?></div>
<div class="full form-actions"><button type="submit"><?=$old?'Guardar nueva versión':'Guardar afirmación'?></button><a class="text-link" href="?page=directorio">Volver al directorio</a></div></form></section>
<aside class="panel source-preview"><span class="eyebrow">RESPALDO CONSULTABLE</span><h2>Primero la evidencia</h2><p class="helper">Selecciona una fuente para consultar el fragmento. Copia una cita exacta y registra el localizador.</p><?php foreach($fuentes as $f):?><div class="source-option" data-source="<?=h($f['id'])?>" hidden><div class="badge-row"><?=demo($f['es_demo'])?><span class="record-code"><?=h($f['codigo'])?></span></div><h3><?=sourceLink($f)?></h3><dl><dt>Fecha de consulta</dt><dd><?=h($f['fecha_consulta'])?></dd><dt>Fecha del documento</dt><dd><?=h($f['fecha_dato']??'No documentada')?></dd></dl><pre><?=h($f['texto_saneado'])?></pre></div><?php endforeach;?><div class="notice">Sin fuente no hay guardado. La aplicación valida la entrada y la base impone la restricción.</div></aside></div>
<?php endif;
}catch(Throwable $e){ if(!$error)echo '<div class="alert error" role="alert">'.h($e instanceof DomainException?$e->getMessage():'No se pudo cargar el contenido. Revisa la instalación y la base.').'</div>'; }
?>
<footer>PREVERIX · Agentes, auditoría y base de evidencias <span>Datos DEMO ≠ hallazgos reales · <?=date('d/m/Y')?> · America/Lima</span></footer></main></div></body></html>
