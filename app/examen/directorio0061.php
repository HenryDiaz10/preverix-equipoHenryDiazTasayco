<?php
$manualExam=query("SELECT a.*,COALESCE(c.titulo_original,p.nombre) sujeto FROM afirmacion a LEFT JOIN cargo c ON c.id=a.cargo_id LEFT JOIN persona p ON p.id=a.persona_id WHERE a.codigo LIKE 'DEMO-AF-EXF-0061-%' ORDER BY a.codigo");
if($manualExam):?>
<section class="panel"><h2>EXF-0061 · Revisión manual de la fuente nueva</h2><p class="helper">Los cuatro registros fueron revisados en P4. La salida del extractor se consulta por separado. Fuente simulada: DEMO-F-EXF-0061.</p>
<div class="table-wrap"><table><thead><tr><th>Observación</th><th>Tratamiento revisado</th><th>Evidencia y vigencia</th><th>Detalle</th></tr></thead><tbody>
<?php foreach($manualExam as $examClaim):$examType=$examClaim['cargo_id']?'cargo':'persona';?><tr><td><?=h($examClaim['codigo'])?><small><?=h($examClaim['sujeto'])?></small></td><td><?=h($examClaim['valor'])?><?php if($examClaim['traduccion_es']):?><small>Traducción: <?=h($examClaim['traduccion_es'])?></small><span class="badge neutral">Vacante sin titular</span><?php endif;?></td><td><?=badge($examClaim['estado_evidencia'])?><?=badge($examClaim['vigencia'])?><?=demo(1)?></td><td><a href="<?=h(url('detalle',['tipo'=>$examType,'id'=>$examClaim[$examType.'_id']]))?>">Ver evidencia →</a></td></tr><?php endforeach;?>
</tbody></table></div></section>
<?php endif;?>
