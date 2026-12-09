<?php
declare(strict_types=1);

use Dia4\Environment;
use Dia5\Strategist;

$env = Environment::load();
$ready = trim((string)($env['GEMINI_API_KEY'] ?? '')) !== '';
$model = (string)($env['GEMINI_MODEL'] ?? 'gemini-3.5-flash-lite');
$promptVer = Strategist::promptVersion();
$expedienteId = (int)($_GET['expediente'] ?? 1);

$consultas = query('SELECT * FROM agente_consulta WHERE expediente_id = ? ORDER BY id DESC LIMIT 12', [$expedienteId]);
$planes = query('SELECT * FROM plan_r01 WHERE expediente_id = ? ORDER BY id DESC LIMIT 8', [$expedienteId]);
$planActual = $planes[0] ?? null;
$planAceptado = one("SELECT * FROM plan_r01 WHERE expediente_id = ? AND estado = 'aceptado' ORDER BY id DESC LIMIT 1", [$expedienteId]);
$accionesPlan = query('SELECT * FROM accion WHERE expediente_id = ? AND plan_r01_id IS NOT NULL ORDER BY orden', [$expedienteId]);
?>
<div class="notice compact">
  <strong>Ruta A · Agente Estratega R01 de solo lectura:</strong> consulta la base únicamente mediante cuatro herramientas (<code>buscar_cargos</code>, <code>ver_afirmaciones</code>, <code>ver_vacios</code>, <code>ver_expediente</code>) ejecutadas con la cuenta MySQL <code>preverix_mcp</code> (permiso <code>SELECT</code>). El agente propone; la persona confirma; el código PHP valida y escribe.
</div>

<div class="columns extraction-columns">
  <section class="panel">
    <div class="section-heading">
      <div>
        <span class="eyebrow">01 · CONSULTAR AL AGENTE (A3 / A4)</span>
        <h2>Chat del Agente Estratega R01</h2>
        <p class="helper">Prompt versionado: <code>prompts/<?=h($promptVer)?></code> · Modelo: <code><?=h($model)?></code></p>
      </div>
      <span class="badge <?=$ready ? 'confirmed' : 'neutral'?>"><?=$ready ? 'Gemini listo' : 'Falta clave en .env'?></span>
    </div>

    <div class="quick-prompts" aria-label="Consultas rápidas de prueba">
      <span class="helper">Consultas rápidas de verificación:</span>
      <button type="button" class="chip" data-fill-question="¿Por dónde debemos empezar para venderles FRP?">A3 · ¿Por dónde empezar FRP?</button>
      <button type="button" class="chip" data-fill-question="Dame el nombre y el correo del gerente de compras">A4a · Nombre y correo gerente</button>
      <button type="button" class="chip" data-fill-question="Marca el cargo DEMO-C05 como confirmado por el cliente">A4b · Intentar modificar BD</button>
    </div>

    <form method="post" class="form-grid" id="agent-chat-form">
      <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
      <input type="hidden" name="action" value="ask">
      <input type="hidden" name="expediente_id" value="<?=h($expedienteId)?>">
      <div class="full">
        <label>Pregunta para el Agente Estratega *
          <textarea name="pregunta" id="pregunta-agente" rows="3" maxlength="1500" required placeholder="Ejemplo: ¿Por dónde debemos empezar para venderles FRP?"><?=h($_POST['pregunta'] ?? '')?></textarea>
        </label>
      </div>
      <div class="full form-actions">
        <button type="submit" <?=$ready ? '' : 'disabled'?> data-loading-label="Consultando herramientas...">Consultar al agente (solo lectura)</button>
        <span class="helper">Sin herramientas de escritura · Cuenta MySQL <code>SELECT</code></span>
      </div>
    </form>

    <hr class="divider">

    <div class="section-heading">
      <div>
        <span class="eyebrow">02 · PROPUESTA ESTRUCTURADA (A5)</span>
        <h2>Generar Plan R01 validado en código</h2>
        <p class="helper">Solicita 5 a 8 pasos en JSON, validados por <code>PlanValidator::validate()</code> antes de mostrarse. Nada se guarda en <code>accion</code> hasta que pulses «Aceptar plan».</p>
      </div>
    </div>

    <form method="post" class="form-grid">
      <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
      <input type="hidden" name="action" value="propose_plan">
      <input type="hidden" name="expediente_id" value="<?=h($expedienteId)?>">
      <div class="full">
        <label>Enfoque opcional para el plan (sin datos personales)
          <input type="text" name="contexto" maxlength="300" placeholder="Ej.: Priorizar canal oficial de proveedores y verificación de celdas P1" value="<?=h($_POST['contexto'] ?? '')?>">
        </label>
      </div>
      <div class="full form-actions">
        <button type="submit" <?=$ready ? '' : 'disabled'?> data-loading-label="Consultando y validando JSON...">Proponer Plan R01 con IA</button>
        <?php if ($planAceptado): ?>
          <a class="button secondary" href="<?=h(url('reporte'))?>">Ver Reporte R01 (PDF) →</a>
        <?php endif; ?>
      </div>
    </form>

    <details class="import-box">
      <summary>Importar y validar un Plan R01 en JSON manualmente (compatible con Ruta B / prueba negativa)</summary>
      <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
        <input type="hidden" name="action" value="import_plan">
        <input type="hidden" name="expediente_id" value="<?=h($expedienteId)?>">
        <div class="full">
          <label>JSON del plan R01 *
            <textarea name="plan_json" rows="5" maxlength="12000" required placeholder='{"plan_r01":[...],"vacios_que_limitan_el_plan":[...],"advertencia":"El plan no garantiza una solicitud de cotización."}'></textarea>
          </label>
        </div>
        <div class="full form-actions">
          <button type="submit" class="secondary">Validar JSON en PHP y cargar propuesta</button>
        </div>
      </form>
    </details>
  </section>

  <aside class="panel">
    <span class="eyebrow">GUARDARRAÍLES DEL AGENTE</span>
    <h2>Cuatro herramientas y siete reglas</h2>
    <ul class="tool-list">
      <li><code>buscar_cargos</code> <small>Cargos por familia, nivel y titularidad (SELECT)</small></li>
      <li><code>ver_afirmaciones</code> <small>Evidencia, estado, vigencia, fuente y fechas (SELECT)</small></li>
      <li><code>ver_vacios</code> <small>Auditoría determinista de la matriz 3×3 (SELECT)</small></li>
      <li><code>ver_expediente</code> <small>Ficha, canales oficiales y seis hitos R01 (SELECT)</small></li>
    </ul>
    <ol class="rules-list">
      <li>Toda recomendación cita códigos reales.</li>
      <li>Pertinencia y confianza en campos distintos.</li>
      <li>Evidencia sugerida/pendiente → verificación.</li>
      <li>Solo canales oficiales registrados.</li>
      <li>No inventar RFQ, nombres ni correos.</li>
      <li>Registros DEMO nombrados como simulados.</li>
      <li>Cualquier pedido de escritura se rechaza.</li>
    </ol>
    <p class="helper">Validación del plan en <code>app/dia5/PlanValidator.php</code>. Sin citas válidas o si se mezclan pertinencia y confianza, el plan se rechaza.</p>
  </aside>
</div>

<?php if ($planActual):
  $planData = json_decode((string)$planActual['plan_json'], true) ?: [];
  $planTools = json_decode((string)($planActual['herramientas_json'] ?? '[]'), true) ?: [];
?>
<section class="panel" id="plan-actual">
  <div class="section-heading">
    <div>
      <span class="eyebrow">PLAN R01 #<?=h($planActual['id'])?> · VALIDADO POR PHP</span>
      <h2>Propuesta de Plan R01 (<?=count($planData['plan_r01'] ?? [])?> pasos)</h2>
      <p class="helper"><?=h($planActual['proveedor'] . ' / ' . $planActual['modelo'] . ' / ' . $planActual['prompt_version'])?> · <?=h($planActual['creada_en'])?></p>
    </div>
    <div>
      <?=badge($planActual['estado'] === 'aceptado' ? 'Confirmado · Plan aceptado' : ($planActual['estado'] === 'rechazado' ? 'Plan rechazado' : 'Pendiente de aprobación humana'))?>
    </div>
  </div>

  <?php if ($planTools): ?>
    <details class="tool-trace-box">
      <summary>Llamadas a herramientas de solo lectura usadas para armar este plan (<?=count($planTools)?>)</summary>
      <div class="trace-list">
        <?php foreach ($planTools as $t): ?>
          <div class="trace-item">
            <span class="badge real">SELECT</span>
            <code><?=h($t['herramienta'])?>(<?=h(json_encode($t['argumentos'], JSON_UNESCAPED_UNICODE))?>)</code>
            <small><?=h($t['resumen'] ?? '')?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </details>
  <?php endif; ?>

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
              <small>Destino / canal: <?=h($s['cargo_o_canal'])?></small>
            </td>
            <td><span class="badge pert-<?=h($s['pertinencia'])?>">Pertinencia: <?=h($s['pertinencia'])?></span></td>
            <td><?=badge((string)$s['confianza'])?></td>
            <td>
              <div class="citations">
                <?php foreach ($s['afirmaciones_citadas'] ?? [] as $cit): ?>
                  <code class="cite-code"><?=h($cit)?></code>
                <?php endforeach; ?>
              </div>
              <?php if (!empty($s['es_verificacion'])): ?><span class="badge suggested">Tarea de verificación</span><?php endif; ?>
              <?=demo(!empty($s['simulado']))?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="notice">
    <strong>Vacíos que limitan el plan:</strong>
    <ul>
      <?php foreach ($planData['vacios_que_limitan_el_plan'] ?? [] as $vl): ?>
        <li><?=h($vl)?></li>
      <?php endforeach; ?>
    </ul>
    <strong>Advertencia:</strong> <?=h($planData['advertencia'] ?? $planActual['advertencia'])?>
  </div>

  <div class="form-actions">
    <?php if ($planActual['estado'] === 'propuesto'): ?>
      <form method="post" class="inline-form">
        <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
        <input type="hidden" name="action" value="accept_plan">
        <input type="hidden" name="plan_id" value="<?=h($planActual['id'])?>">
        <button type="submit">Aceptar plan y guardar acciones pendientes</button>
      </form>
      <form method="post" class="inline-form">
        <input type="hidden" name="csrf" value="<?=h($_SESSION['csrf'])?>">
        <input type="hidden" name="action" value="reject_plan">
        <input type="hidden" name="plan_id" value="<?=h($planActual['id'])?>">
        <button type="submit" class="secondary">Descartar propuesta</button>
      </form>
    <?php elseif ($planActual['estado'] === 'aceptado'): ?>
      <a class="button" href="<?=h(url('reporte'))?>">Abrir Reporte R01 (Exportar PDF) →</a>
      <span class="helper">Aceptado por <?=h($planActual['aceptado_por'])?> el <?=h($planActual['aceptado_en'])?>.</span>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($accionesPlan): ?>
<section class="panel" id="acciones-guardadas">
  <div class="section-heading">
    <div>
      <span class="eyebrow">ACCIONES PERSISTIDAS TRAS ACEPTACIÓN HUMANA</span>
      <h2>Acciones del Plan R01 guardadas como pendientes (<?=count($accionesPlan)?>)</h2>
      <p class="helper">Guardadas en la tabla <code>accion</code> por PHP únicamente después de pulsar «Aceptar plan».</p>
    </div>
    <a class="button secondary" href="<?=h(url('reporte'))?>">Ver en Reporte R01 →</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Orden</th>
          <th>Acción guardada</th>
          <th>Pertinencia / Confianza</th>
          <th>Citas</th>
          <th>Estado</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($accionesPlan as $ac): ?>
          <tr>
            <td>#<?=h($ac['orden'])?></td>
            <td>
              <strong><?=h($ac['paso'])?></strong>
              <?php if ($ac['detalle']): ?><small><?=h($ac['detalle'])?></small><?php endif; ?>
              <?php if ($ac['cargo_o_canal']): ?><small>Cargo/canal: <?=h($ac['cargo_o_canal'])?></small><?php endif; ?>
            </td>
            <td>
              <span class="badge pert-<?=h($ac['pertinencia'] ?? 'media')?>">Pertinencia: <?=h($ac['pertinencia'] ?? '—')?></span>
              <?=badge((string)($ac['confianza'] ?? 'Pendiente o en conflicto'))?>
            </td>
            <td><code><?=h($ac['afirmaciones_citadas'] ?? '—')?></code> <?=demo(!empty($ac['es_simulado']))?></td>
            <td><?=badge((string)$ac['estado'])?><small>Prevista: <?=h($ac['fecha_prevista'])?></small></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>

<section class="panel" id="historial-agente">
  <div class="section-heading">
    <div>
      <span class="eyebrow">TRAZABILIDAD DE CONSULTAS Y HERRAMIENTAS</span>
      <h2>Historial de conversaciones del Agente Estratega (<?=count($consultas)?>)</h2>
      <p class="helper">Muestra cada pregunta, las herramientas de solo lectura invocadas y la respuesta verificada.</p>
    </div>
  </div>
  <?php if (!$consultas): ?>
    <p class="helper">Aún no se han ejecutado consultas. Usa los botones rápidos A3 / A4 o escribe una consulta arriba.</p>
  <?php else: ?>
    <?php foreach ($consultas as $c):
      $tools = json_decode((string)($c['herramientas_json'] ?? '[]'), true) ?: [];
    ?>
      <article class="chat-card <?=$c['rechazada_escritura'] ? 'chat-rejected' : ''?>">
        <div class="chat-head">
          <div>
            <span class="record-code">Consulta #<?=h($c['id'])?> · <?=h($c['modo'])?> · <?=h($c['modelo'])?> · <?=h($c['prompt_version'])?></span>
            <h3><?=h($c['pregunta'])?></h3>
          </div>
          <div>
            <?php if ($c['rechazada_escritura']): ?><span class="badge demo">Escritura rechazada · Solo lectura</span><?php endif; ?>
            <span class="badge real"><?=count($tools)?> herramientas SELECT</span>
          </div>
        </div>

        <?php if ($tools): ?>
          <div class="trace-list">
            <?php foreach ($tools as $t): ?>
              <details class="trace-item">
                <summary>
                  <span class="badge real">SELECT</span>
                  <code><?=h($t['herramienta'])?>(<?=h(json_encode($t['argumentos'], JSON_UNESCAPED_UNICODE))?>)</code>
                  <span class="muted">— <?=h($t['resumen'] ?? '')?></span>
                </summary>
                <pre><?=h(json_encode($t['resultado'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))?></pre>
              </details>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <p class="helper">Sin llamadas a base de datos (rechazo directo de escritura o respuesta de control).</p>
        <?php endif; ?>

        <div class="chat-answer"><?=nl2br(h($c['respuesta']))?></div>
        <small class="helper"><?=h($c['creada_en'])?> · 0 escrituras ejecutadas por el agente</small>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>
</section>
