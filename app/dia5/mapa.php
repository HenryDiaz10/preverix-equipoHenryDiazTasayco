<?php
declare(strict_types=1);

use Dia5\Auditor;

$simular = (($_GET['simular'] ?? '') === '1');
$expedienteId = (int)($_GET['expediente'] ?? 1);
$auditoria = Auditor::auditar(db(), $expedienteId, $simular);

$celdaActiva = (string)($_GET['celda'] ?? '');
$celdaDetalle = null;
$grid = [];
foreach ($auditoria['celdas'] as $c) {
    $grid[$c['familia']][$c['nivel']] = $c;
    if ($celdaActiva !== '' && $c['celda'] === $celdaActiva) {
        $celdaDetalle = $c;
    }
}

$informes = query('SELECT * FROM informe_auditoria WHERE expediente_id = ? ORDER BY id DESC LIMIT 10', [$expedienteId]);
$av = $auditoria['avance_matriz'];
?>
<div class="notice compact">
  <strong>Auditor determinista en código PHP (sin IA):</strong> recorre las 9 celdas de la matriz D0 y clasifica cada una en los cinco estados normativos. Los registros simulados conservan la etiqueta <b>Simulado</b>. Nunca se declara cobertura total.
</div>

<div class="stats">
  <div class="stat">
    <div class="stat-heading"><span>Con evidencia del cliente</span><span class="stat-icon"><?=icon('check')?></span></div>
    <strong><?=h($av['celdas_con_evidencia_cliente'])?></strong>
    <small>de <?=h($av['celdas_recibidas'])?> celdas evaluadas</small>
  </div>
  <div class="stat stat-personas">
    <div class="stat-heading"><span>Evidencia parcial</span><span class="stat-icon"><?=icon('clock')?></span></div>
    <strong><?=h($av['celdas_evidencia_parcial'])?></strong>
    <small>Tercero / profesional / usuario</small>
  </div>
  <div class="stat stat-afirmaciones">
    <div class="stat-heading"><span>Solo sugerida</span><span class="stat-icon"><?=icon('spark')?></span></div>
    <strong><?=h($av['celdas_solo_sugerida'])?></strong>
    <small>Sugerido o en conflicto</small>
  </div>
  <div class="stat stat-fuentes">
    <div class="stat-heading"><span>Sin evidencia / Vacíos totales</span><span class="stat-icon"><?=icon('shield')?></span></div>
    <strong><?=h($av['celdas_sin_evidencia'])?> / <?=h($av['celdas_con_vacio'])?></strong>
    <small>No aplica: <?=h($av['celdas_no_aplica'])?> · Cobertura total: No</small>
  </div>
</div>

<?php if ($simular): ?>
  <div class="alert success" role="status">
    <strong>Modo de simulación A2 (en memoria, sin modificar la base de datos):</strong> se simulan todas las celdas aplicables con evidencia vigente del cliente para comprobar la regla de cierre obligatoria.
  </div>
<?php endif; ?>

<section class="panel">
  <div class="section-heading">
    <div>
      <span class="eyebrow">D5 · MAPA FAMILIA × NIVEL (SECCIÓN F DEL D0)</span>
      <h2>Cobertura de la matriz 3 × 3</h2>
      <p class="helper">Haz clic en cualquier celda para inspeccionar sus cargos y evidencia (P3). El estado se calcula por código, nunca por IA.</p>
    </div>
    <div class="action-bar">
      <?php if ($simular): ?>
        <a class="button secondary" href="<?=h(url('mapa'))?>">Volver a auditoría real</a>
      <?php else: ?>
        <a class="button secondary" href="<?=h(url('mapa', ['simular' => '1']))?>">Simular todas cubiertas (A2)</a>
      <?php endif; ?>
      <a class="button" href="<?=h(url('agente'))?>">Ir al Agente R01 →</a>
    </div>
  </div>

  <div class="map-legend" aria-label="Leyenda de estados de cobertura">
    <span class="map-pill cell-covered">Con evidencia del cliente</span>
    <span class="map-pill cell-partial">Evidencia parcial</span>
    <span class="map-pill cell-suggested">Solo sugerida</span>
    <span class="map-pill cell-empty">Sin evidencia</span>
    <span class="map-pill cell-na">No aplica</span>
  </div>

  <div class="table-wrap">
    <table class="matrix-table">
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
              if (!$c): ?>
                <td><span class="muted">Sin celda</span></td>
              <?php continue; endif;
              $cls = Auditor::claseEstado($c['estado']);
              $isSelected = ($celdaActiva === $c['celda']);
            ?>
              <td>
                <a class="matrix-cell <?=h($cls)?> <?=$isSelected ? 'selected' : ''?>" href="<?=h(url('mapa', array_filter(['celda' => $c['celda'], 'simular' => $simular ? '1' : null])))?>">
                  <div class="matrix-cell-top">
                    <span class="matrix-code"><?=h($c['celda'])?> · <?=h($c['prioridad'])?></span>
                    <?php if ($c['tiene_simulados']): ?><span class="badge demo">Simulado</span><?php endif; ?>
                  </div>
                  <strong class="matrix-state"><?=h($c['estado'])?></strong>
                  <div class="matrix-counts">
                    <span><?=h($c['total_cargos'])?> <?=((int)$c['total_cargos'] === 1 ? 'cargo' : 'cargos')?></span>
                    <span>·</span>
                    <span><?=h($c['total_afirmaciones'])?> afirm.</span>
                  </div>
                </a>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="closing-rule <?=count($auditoria['vacios']) === 0 ? 'closing-zero' : ''?>" role="status">
    <strong>Regla de cierre del auditor:</strong>
    <span><?=h($auditoria['mensaje_cierre'])?></span>
  </div>
</section>

<?php if ($celdaDetalle): ?>
<section class="panel" id="detalle-celda">
  <div class="section-heading">
    <div>
      <span class="eyebrow">CELDA SELECCIONADA · <?=h($celdaDetalle['celda'])?> (<?=h($celdaDetalle['prioridad'])?>)</span>
      <h2><?=h($celdaDetalle['familia'])?> · <?=h($celdaDetalle['nivel'])?></h2>
      <p class="helper">Estado calculado: <strong><?=h($celdaDetalle['estado'])?></strong> · <?=h($celdaDetalle['total_cargos'])?> cargos · <?=h($celdaDetalle['total_afirmaciones'])?> afirmaciones actuales.</p>
    </div>
    <a class="button secondary" href="<?=h(url('mapa', $simular ? ['simular' => '1'] : []))?>">Cerrar detalle</a>
  </div>
  <?php if ($celdaDetalle['motivo']): ?>
    <div class="notice compact">
      <strong>Motivo del vacío:</strong> <?=h($celdaDetalle['motivo'])?><br>
      <strong>Tarea correctiva:</strong> <?=h($celdaDetalle['tarea_correctiva'])?>
    </div>
  <?php endif; ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Cargo</th>
          <th>Traducción</th>
          <th>Afirmaciones y estados</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($celdaDetalle['cargos'] as $cg): ?>
          <tr>
            <td>
              <span class="record-code"><?=h($cg['codigo'])?></span>
              <strong><?=h($cg['titulo_original'])?></strong>
              <?=demo($cg['es_demo'])?>
            </td>
            <td><?=h($cg['traduccion_es'] ?? '—')?></td>
            <td>
              <?php foreach ($cg['estados'] as $est): ?><?=badge($est)?><?php endforeach; ?>
              <?php if (!$cg['estados']): ?><span class="empty-label">Sin afirmaciones registradas</span><?php endif; ?>
              <small><?=h($cg['total_afirmaciones'])?> afirmaciones actuales</small>
            </td>
            <td>
              <a class="table-link" href="<?=h(url('detalle', ['tipo' => 'cargo', 'id' => $cg['id']]))?>">Ver evidencia (P3) →</a><br>
              <a class="table-link" href="<?=h(url('afirmacion', array_filter(['sujeto' => 'cargo:' . $cg['id'], 'preset' => $celdaDetalle['celda'] === 'M-09' ? 'a2' : null])))?>">+ Registrar evidencia (P4)</a>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$celdaDetalle['cargos']): ?>
          <tr><td colspan="4" class="empty">No hay cargos registrados en esta celda. Un resultado vacío no demuestra inexistencia.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>

<section class="panel">
  <div class="section-heading">
    <div>
      <span class="eyebrow">AUDITORÍA DE VACÍOS</span>
      <h2>Lista de vacíos y tareas correctivas (<?=count($auditoria['vacios'])?>)</h2>
      <p class="helper">Incluye las consultas ES/EN previstas en el D0. Solo las celdas «No aplica» y «Con evidencia del cliente» no generan vacío.</p>
    </div>
    <a class="button secondary" href="api/auditoria.php?expediente=<?=h($expedienteId)?>" target="_blank" rel="noopener">Ver JSON del auditor ↗</a>
  </div>

  <?php if (count($auditoria['vacios']) === 0): ?>
    <div class="alert success" role="status">
      <strong><?=h(Auditor::FRASE_CIERRE_SIN_VACIOS)?></strong>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Celda</th>
            <th>Estado</th>
            <th>Motivo detectado</th>
            <th>Tarea correctiva (con consultas D0)</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($auditoria['vacios'] as $v): ?>
            <tr>
              <td>
                <strong><a href="<?=h(url('mapa', ['celda' => $v['celda']]))?>"><?=h($v['celda'])?></a></strong>
                <small><?=h($v['familia'])?></small>
                <small><?=h($v['nivel'])?> · <?=h($v['prioridad'])?></small>
              </td>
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

<section class="panel" id="informes-n8n">
  <div class="section-heading">
    <div>
      <span class="eyebrow">ORQUESTACIÓN n8n · AUDITORÍA AUTOMATIZADA</span>
      <h2>Informes de auditoría guardados (<?=count($informes)?>)</h2>
      <p class="helper">Recibidos vía <code>api/informe.php</code> desde el flujo de n8n (validado a ≤ 1000 caracteres y almacenado solo como dato).</p>
    </div>
    <span class="badge neutral">Sin envío externo</span>
  </div>
  <?php if (!$informes): ?>
    <p class="helper">Todavía no se ha registrado un informe automático desde n8n. Al ejecutar el flujo <code>n8n/flujo_auditoria.json</code> aparecerá aquí con su fecha y resumen de cinco líneas.</p>
  <?php else: ?>
    <?php foreach ($informes as $inf): ?>
      <article class="report-card">
        <div class="report-card-head">
          <div>
            <strong>Informe #<?=h($inf['id'])?> · <?=h($inf['origen'])?></strong>
            <small><?=h($inf['creada_en'])?> · Vacíos reportados: <?=h($inf['total_vacios'])?></small>
          </div>
          <?=badge($inf['estado_auditoria'] === 'sin_vacios_detectados' ? 'sin vacíos detectados' : 'con vacíos (' . $inf['total_vacios'] . ')')?>
        </div>
        <pre class="report-summary"><?=h($inf['resumen'])?></pre>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
