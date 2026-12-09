<?php
declare(strict_types=1);

use Dia5\Auditor;

$expedienteId = (int)($_GET['expediente'] ?? 1);
$org = one('SELECT * FROM organizacion WHERE id = 1');
$ex = one('SELECT * FROM expediente WHERE id = ?', [$expedienteId]) ?? one('SELECT * FROM expediente ORDER BY id LIMIT 1');
$auditoria = Auditor::auditar(db(), (int)$ex['id'], false);

$grid = [];
foreach ($auditoria['celdas'] as $c) {
    $grid[$c['familia']][$c['nivel']] = $c;
}

$planAceptado = one("SELECT * FROM plan_r01 WHERE expediente_id = ? AND estado = 'aceptado' ORDER BY id DESC LIMIT 1", [(int)$ex['id']]);
$planMostrar = $planAceptado ?? one('SELECT * FROM plan_r01 WHERE expediente_id = ? ORDER BY id DESC LIMIT 1', [(int)$ex['id']]);
$planData = $planMostrar ? (json_decode((string)$planMostrar['plan_json'], true) ?: []) : null;
$hitosBase = query('SELECT * FROM accion WHERE expediente_id = ? AND plan_r01_id IS NULL ORDER BY orden', [(int)$ex['id']]);
$accionesPlan = $planAceptado ? query('SELECT * FROM accion WHERE expediente_id = ? AND plan_r01_id = ? ORDER BY orden', [(int)$ex['id'], (int)$planAceptado['id']]) : [];
$ultimoInforme = one('SELECT * FROM informe_auditoria WHERE expediente_id = ? ORDER BY id DESC LIMIT 1', [(int)$ex['id']]);
$fuentesOficiales = query('SELECT * FROM fuente WHERE es_demo = 0 AND es_oficial_validada = 1 ORDER BY id');
?>
<div class="report-toolbar no-print">
  <div>
    <strong>Vista imprimible del Reporte R01</strong>
    <span class="helper">Usa «Imprimir / Guardar como PDF» para exportar este expediente completo (se guarda como ejemplo en <code>docs/reporte-r01.pdf</code>).</span>
  </div>
  <div class="action-bar">
    <a class="button secondary" href="<?=h(url('agente'))?>">← Volver al Agente R01</a>
    <button type="button" data-print-report>Imprimir / Guardar como PDF</button>
  </div>
</div>

<div class="report-sheet">
  <section class="panel report-header">
    <div class="section-heading">
      <div>
        <span class="eyebrow">REPORTE R01 · PREVERIX · <?=date('Y-m-d H:i')?> AMERICA/LIMA</span>
        <h2>Expediente comercial FRP/PRFV · <?=h($org['razon_social'])?></h2>
        <p class="helper">Responsable: Henry Díaz Tasayco · Ruta <?=h($ex['ruta'])?> · Profundidad <?=h($ex['profundidad'])?> · Modo <?=h($ex['modo'])?></p>
      </div>
      <img class="client-logo client-logo-compact" src="assets/images/las-bambas.png" width="1593" height="987" alt="<?=h($org['nombre_comercial'])?>">
    </div>

    <div class="report-meta-grid">
      <div><span>Cliente objetivo</span><strong><?=h($org['razon_social'])?> (<?=h($ex['pais'])?>)</strong><small>Dominio: <?=h($org['dominio_oficial'])?></small></div>
      <div><span>Oferta FRP/PRFV</span><strong><?=h($ex['oferta'])?></strong><small>Sin garantía de venta ni RFQ automática</small></div>
      <div><span>Objetivo R01</span><strong><?=h($ex['objetivo'])?></strong><small>Cierre solo con RFQ oficial recibida y revisada</small></div>
    </div>

    <div class="report-sources">
      <strong>Canales y fuentes oficiales registradas:</strong>
      <?php foreach ($fuentesOficiales as $f): ?>
        <span class="badge real"><?=h($f['codigo'])?> · <?=h($f['referencia'])?> (consulta: <?=h($f['fecha_consulta'])?>)</span>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="panel">
    <span class="eyebrow">1 · MAPA FAMILIA × NIVEL (MATRIZ 3 × 3 DEL D0)</span>
    <h2>Cobertura de evidencias por celda</h2>
    <div class="table-wrap">
      <table class="matrix-table compact-matrix">
        <thead>
          <tr>
            <th>Familia funcional</th>
            <?php foreach (Auditor::NIVELES_MATRIZ as $nivel): ?>
              <th><?=h($nivel)?></th>
            <?php endforeach; ?>
          </tr>
        </thead>
        <tbody>
          <?php foreach (Auditor::FAMILIAS_MATRIZ as $familia): ?>
            <tr>
              <th scope="row" class="matrix-row-head"><?=h($familia)?></th>
              <?php foreach (Auditor::NIVELES_MATRIZ as $nivel):
                $c = $grid[$familia][$nivel] ?? null;
                if (!$c) { echo '<td>—</td>'; continue; }
                $cls = Auditor::claseEstado($c['estado']);
              ?>
                <td>
                  <div class="matrix-cell <?=h($cls)?>">
                    <div class="matrix-cell-top">
                      <span class="matrix-code"><?=h($c['celda'])?> · <?=h($c['prioridad'])?></span>
                      <?php if ($c['tiene_simulados']): ?><span class="badge demo">Simulado</span><?php endif; ?>
                    </div>
                    <strong class="matrix-state"><?=h($c['estado'])?></strong>
                    <div class="matrix-counts"><?=h($c['total_cargos'])?> cargos · <?=h($c['total_afirmaciones'])?> afirm.</div>
                  </div>
                </td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="closing-rule"><strong>Regla de cierre:</strong> <?=h($auditoria['mensaje_cierre'])?></p>
  </section>

  <section class="panel">
    <span class="eyebrow">2 · VACÍOS DETECTADOS POR EL AUDITOR (<?=count($auditoria['vacios'])?>)</span>
    <h2>Brechas de evidencia y tareas correctivas</h2>
    <?php if (!$auditoria['vacios']): ?>
      <p><strong><?=h(Auditor::FRASE_CIERRE_SIN_VACIOS)?></strong></p>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Celda</th>
              <th>Estado</th>
              <th>Motivo</th>
              <th>Tarea correctiva (con consultas D0)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($auditoria['vacios'] as $v): ?>
              <tr>
                <td><strong><?=h($v['celda'])?></strong><small><?=h($v['familia'])?> · <?=h($v['nivel'])?></small></td>
                <td><span class="map-pill <?=h(Auditor::claseEstado($v['estado']))?>"><?=h($v['estado'])?></span></td>
                <td><?=h($v['motivo'])?></td>
                <td><?=h($v['tarea_correctiva'])?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="panel">
    <div class="section-heading">
      <div>
        <span class="eyebrow">3 · PLAN R01 <?= $planAceptado ? 'ACEPTADO' : 'PROPUESTO' ?></span>
        <h2>Plan de acción R01 con citas, pertinencia y confianza separadas</h2>
      </div>
      <?php if ($planAceptado): ?>
        <span class="badge confirmed">Aceptado · #<?=h($planAceptado['id'])?> (<?=h($planAceptado['aceptado_en'])?>)</span>
      <?php elseif ($planMostrar): ?>
        <span class="badge neutral">Pendiente de aceptación (#<?=h($planMostrar['id'])?>)</span>
      <?php endif; ?>
    </div>

    <?php if (!$planData): ?>
      <div class="notice compact">Todavía no se ha generado ni aceptado un Plan R01. Ve a <a href="<?=h(url('agente'))?>">Agente R01</a> para solicitar y aceptar el plan.</div>
    <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Paso</th>
              <th>Acción y cargo / canal oficial</th>
              <th>Pertinencia (FRP)</th>
              <th>Confianza (Evidencia)</th>
              <th>Citas y etiquetas</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($planData['plan_r01'] ?? [] as $s): ?>
              <tr>
                <td><strong>#<?=h($s['paso'])?></strong></td>
                <td>
                  <strong><?=h($s['accion'])?></strong>
                  <small>Cargo / canal: <?=h($s['cargo_o_canal'])?></small>
                </td>
                <td><span class="badge pert-<?=h($s['pertinencia'])?>">Pertinencia: <?=h($s['pertinencia'])?></span></td>
                <td><?=badge((string)$s['confianza'])?></td>
                <td>
                  <code><?=h(implode(', ', $s['afirmaciones_citadas'] ?? []))?></code><br>
                  <?php if (!empty($s['es_verificacion'])): ?><span class="badge suggested">Verificación</span><?php endif; ?>
                  <?=demo(!empty($s['simulado']))?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="notice">
        <strong>Vacíos que limitan este plan:</strong>
        <ul>
          <?php foreach ($planData['vacios_que_limitan_el_plan'] ?? [] as $vl): ?>
            <li><?=h($vl)?></li>
          <?php endforeach; ?>
        </ul>
        <p><strong>Advertencia obligatoria:</strong> <?=h($planData['advertencia'] ?? 'El plan no garantiza una solicitud de cotización.')?></p>
        <p><small>Todos los registros marcados como <b>Simulado</b> (prefijo DEMO-) corresponden a escenarios académicos y no representan cargos ni trabajadores reales de Minera Las Bambas.</small></p>
      </div>
    <?php endif; ?>

    <?php if ($accionesPlan): ?>
      <h3>Estado de acciones guardadas en la base (<?=count($accionesPlan)?>)</h3>
      <p class="helper">Todas las acciones del plan aceptado se registraron en estado <b>pendiente</b> tras confirmación humana. Los seis hitos base de R01 permanecen en seguimiento sin RFQ recibida.</p>
    <?php endif; ?>
  </section>

  <?php if ($ultimoInforme): ?>
  <section class="panel">
    <span class="eyebrow">4 · ÚLTIMO INFORME AUTOMATIZADO DE AUDITORÍA (n8n)</span>
    <h2>Resumen guardado el <?=h($ultimoInforme['creada_en'])?></h2>
    <pre class="report-summary"><?=h($ultimoInforme['resumen'])?></pre>
  </section>
  <?php endif; ?>
</div>
