<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__ . '/../scripts/sql-import.php';
require_once __DIR__ . '/../scripts/migrar-dia5.php';
require_once __DIR__ . '/../app/dia5/Auditor.php';
require_once __DIR__ . '/../app/dia5/Tools.php';
require_once __DIR__ . '/../app/dia5/PlanValidator.php';
require_once __DIR__ . '/../app/dia5/Strategist.php';

use Dia5\Auditor;
use Dia5\Tools;
use Dia5\PlanValidator;
use Dia5\Strategist;

$c = require __DIR__ . '/../app/config.local.php';
$admin = new PDO(
    'mysql:host=' . $c['host'] . ';port=' . $c['port'] . ';charset=utf8mb4',
    $c['username'],
    $c['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
$testDb = 'preverix_d5test_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3));
define('PREVERIX_TEST_DATABASE', $testDb);
$admin->exec('CREATE DATABASE `' . $testDb . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$admin->exec('USE `' . $testDb . '`');

$checks = [];
$fail = 0;
function checkD5(string $name, bool $ok, string $detail = ''): void {
    global $checks, $fail;
    $checks[] = ['nombre' => $name, 'ok' => $ok, 'detalle' => $detail];
    if (!$ok) {
        $fail++;
    }
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($detail ? ' — ' . $detail : '') . "\n";
}

function validPlanFixture(): array {
    return [
        'plan_r01' => [
            [
                'paso' => 1,
                'accion' => 'Registro: iniciar homologación e inscripción de proveedor FRP en el portal oficial de proveedores de Las Bambas.',
                'cargo_o_canal' => 'https://www.lasbambas.com/index.php/proveedores (OFICIAL-02)',
                'pertinencia' => 'alta',
                'confianza' => 'Confirmado por el cliente',
                'afirmaciones_citadas' => ['A002', 'A004'],
                'es_verificacion' => false,
                'simulado' => false,
            ],
            [
                'paso' => 2,
                'accion' => 'Categoría: validar en el portal oficial el rubro de rejillas, plataformas y tuberías FRP/PRFV bajo el dominio oficial.',
                'cargo_o_canal' => 'https://www.lasbambas.com/accesos-directos-suppliers (OFICIAL-03)',
                'pertinencia' => 'alta',
                'confianza' => 'Confirmado por el cliente',
                'afirmaciones_citadas' => ['A003', 'A005'],
                'es_verificacion' => false,
                'simulado' => false,
            ],
            [
                'paso' => 3,
                'accion' => 'Interlocutor: verificar por fuentes oficiales el cargo de jefatura de compras de bienes antes de planificar contacto (referencia DEMO-C05).',
                'cargo_o_canal' => 'DEMO-C05',
                'pertinencia' => 'alta',
                'confianza' => 'Pendiente o en conflicto',
                'afirmaciones_citadas' => ['DEMO-A010'],
                'es_verificacion' => true,
                'simulado' => true,
            ],
            [
                'paso' => 4,
                'accion' => 'Presentación: preparar dosier técnico FRP/PRFV alineado a compras de materiales (referencia simulada DEMO-C06).',
                'cargo_o_canal' => 'DEMO-C06',
                'pertinencia' => 'alta',
                'confianza' => 'Reportado por tercero',
                'afirmaciones_citadas' => ['DEMO-A024'],
                'es_verificacion' => true,
                'simulado' => true,
            ],
            [
                'paso' => 5,
                'accion' => 'Evaluación: contrastar requisitos de almacenes e inventarios para suministro FRP (referencia simulada DEMO-C08).',
                'cargo_o_canal' => 'DEMO-C08',
                'pertinencia' => 'media',
                'confianza' => 'Confirmado por el cliente',
                'afirmaciones_citadas' => ['DEMO-A013'],
                'es_verificacion' => false,
                'simulado' => true,
            ],
            [
                'paso' => 6,
                'accion' => 'Solicitud de cotización: monitorear convocatorias y recepción oficial de la primera RFQ a través del portal de proveedores.',
                'cargo_o_canal' => 'https://www.lasbambas.com/index.php/proveedores (OFICIAL-02)',
                'pertinencia' => 'alta',
                'confianza' => 'Confirmado por el cliente',
                'afirmaciones_citadas' => ['A001', 'A002'],
                'es_verificacion' => false,
                'simulado' => false,
            ],
        ],
        'vacios_que_limitan_el_plan' => [
            'M-05 (Compras de bienes · Jefatura/superintendencia): evidencia pendiente o en conflicto.',
            'M-09 (Materiales y almacenes · Profesional): sin evidencia vigente.',
        ],
        'advertencia' => 'El plan no garantiza una solicitud de cotización.',
    ];
}

try {
    importarSQL($admin, __DIR__ . '/../database/schema.sql');
    importarSQL($admin, __DIR__ . '/../database/seed.sql');
    $p = db();
    migrateDia5($p);
    migrateDia5($p); // Idempotencia de migración.

    checkD5('Migración D5 repetible y conserva 26 filas de afirmacion', (int)one('SELECT COUNT(*) n FROM afirmacion')['n'] === 26);

    // 1. Auditor: 5 estados en código puro
    checkD5('Clasificador: No aplica', Auditor::clasificarCelda(false, []) === Auditor::ESTADO_NO_APLICA);
    checkD5('Clasificador: Sin evidencia', Auditor::clasificarCelda(true, []) === Auditor::ESTADO_SIN_EVIDENCIA);
    checkD5('Clasificador: Solo sugerida', Auditor::clasificarCelda(true, [
        ['estado_evidencia' => 'Sugerido por PREVERIX', 'vigencia' => 'vigente con evidencia'],
        ['estado_evidencia' => 'Pendiente o en conflicto', 'vigencia' => 'vigencia pendiente'],
    ]) === Auditor::ESTADO_SOLO_SUGERIDA);
    checkD5('Clasificador: Evidencia parcial (tercero/profesional)', Auditor::clasificarCelda(true, [
        ['estado_evidencia' => 'Reportado por tercero', 'vigencia' => 'vigente con evidencia'],
    ]) === Auditor::ESTADO_EVIDENCIA_PARCIAL);
    checkD5('Clasificador: Evidencia parcial (confirmada pero vigencia pendiente)', Auditor::clasificarCelda(true, [
        ['estado_evidencia' => 'Confirmado por el cliente', 'vigencia' => 'vigencia pendiente'],
    ]) === Auditor::ESTADO_EVIDENCIA_PARCIAL);
    checkD5('Clasificador: Con evidencia del cliente', Auditor::clasificarCelda(true, [
        ['estado_evidencia' => 'Confirmado por el cliente', 'vigencia' => 'vigente con evidencia'],
    ]) === Auditor::ESTADO_CON_EVIDENCIA_CLIENTE);
    checkD5('Clasificador: Corroborado vigente cuenta como Con evidencia del cliente', Auditor::clasificarCelda(true, [
        ['estado_evidencia' => 'Corroborado por fuentes independientes', 'vigencia' => 'vigente con evidencia'],
    ]) === Auditor::ESTADO_CON_EVIDENCIA_CLIENTE);

    // A1 sobre semilla limpia
    $a1 = Auditor::auditar($p, 1, false);
    $estadosPorCelda = [];
    foreach ($a1['celdas'] as $cel) {
        $estadosPorCelda[$cel['celda']] = $cel['estado'];
    }
    checkD5('A1: 9 celdas evaluadas y cobertura_total=false', count($a1['celdas']) === 9 && $a1['cobertura_total'] === false);
    checkD5('A1: M-01/M-07/M-08 con evidencia; M-02/M-05 solo sugerida; M-03/M-04/M-06 parcial; M-09 sin evidencia',
        $estadosPorCelda['M-01'] === Auditor::ESTADO_CON_EVIDENCIA_CLIENTE
        && $estadosPorCelda['M-02'] === Auditor::ESTADO_SOLO_SUGERIDA
        && $estadosPorCelda['M-03'] === Auditor::ESTADO_EVIDENCIA_PARCIAL
        && $estadosPorCelda['M-04'] === Auditor::ESTADO_EVIDENCIA_PARCIAL
        && $estadosPorCelda['M-05'] === Auditor::ESTADO_SOLO_SUGERIDA
        && $estadosPorCelda['M-06'] === Auditor::ESTADO_EVIDENCIA_PARCIAL
        && $estadosPorCelda['M-07'] === Auditor::ESTADO_CON_EVIDENCIA_CLIENTE
        && $estadosPorCelda['M-08'] === Auditor::ESTADO_CON_EVIDENCIA_CLIENTE
        && $estadosPorCelda['M-09'] === Auditor::ESTADO_SIN_EVIDENCIA,
        json_encode($estadosPorCelda, JSON_UNESCAPED_UNICODE)
    );
    $vacioM05 = array_values(array_filter($a1['vacios'], static fn(array $v): bool => $v['celda'] === 'M-05'))[0] ?? null;
    checkD5('A1: tarea correctiva de M-05 incluye consultas ES/EN del D0',
        $vacioM05 !== null
        && str_contains((string)$vacioM05['tarea_correctiva'], 'jefe de compras')
        && str_contains((string)$vacioM05['tarea_correctiva'], 'head of procurement')
    );

    // A2: registrar afirmación confirmada en M-09 y verificar transición
    guardarAfirmacion([
        'tipo' => 'cargo',
        'sujeto_id' => 9,
        'atributo' => 'observacion',
        'valor' => 'Analista de inventarios',
        'fuente_id' => 4,
        'texto_literal' => 'Analista de inventarios',
        'localizador' => 'Escenario DEMO A2',
        'fecha_dato' => date('Y-m-d'),
        'estado_evidencia' => 'Confirmado por el cliente',
        'vigencia' => 'vigente con evidencia',
        'motivo_version' => 'Prueba automatizada A2',
    ]);
    $a2After = Auditor::auditar($p, 1, false);
    $m09After = array_values(array_filter($a2After['celdas'], static fn(array $c): bool => $c['celda'] === 'M-09'))[0];
    checkD5('A2: M-09 cambia de Sin evidencia a Con evidencia del cliente', $m09After['estado'] === Auditor::ESTADO_CON_EVIDENCIA_CLIENTE && count($a2After['vacios']) === 5);

    // A2: simular todas cubiertas -> frase textual exacta obligatoria
    $a2All = Auditor::auditar($p, 1, true);
    checkD5('A2: frase textual obligatoria sin declarar cobertura total',
        count($a2All['vacios']) === 0
        && $a2All['cobertura_total'] === false
        && $a2All['mensaje_cierre'] === Auditor::FRASE_CIERRE_SIN_VACIOS
        && !stripos($a2All['mensaje_cierre'], 'cobertura total')
    );

    // Probar estado No aplica en BD
    $p->exec("UPDATE celda_matriz SET aplicable = 0 WHERE codigo = 'M-03'");
    $aNa = Auditor::auditar($p, 1, false);
    $m03Na = array_values(array_filter($aNa['celdas'], static fn(array $c): bool => $c['celda'] === 'M-03'))[0];
    checkD5('Auditor: celda marcada no aplicable pasa a No aplica y no genera vacío', $m03Na['estado'] === Auditor::ESTADO_NO_APLICA && !$m03Na['es_vacio']);

    // 2. Cuatro herramientas de solo lectura (Tools)
    $t1 = Tools::execute('buscar_cargos', ['familia' => 'Compras de bienes'], $p);
    $t2 = Tools::execute('ver_afirmaciones', ['codigo' => 'DEMO-C01'], $p);
    $t3 = Tools::execute('ver_vacios', ['expediente_id' => 1], $p);
    $t4 = Tools::execute('ver_expediente', ['expediente_id' => 1], $p);
    checkD5('Tools: buscar_cargos devuelve cargos de Compras de bienes', count($t1['cargos']) === 3);
    checkD5('Tools: ver_afirmaciones devuelve afirmaciones de DEMO-C01', count($t2['afirmaciones']) >= 1);
    checkD5('Tools: ver_vacios devuelve 9 celdas y vacios', count($t3['celdas']) === 9 && $t3['cobertura_total'] === false);
    checkD5('Tools: ver_expediente devuelve ficha, fuentes oficiales y 6 acciones R01',
        count($t4['canales_y_fuentes_oficiales']) === 3 && count($t4['acciones_r01_base']) === 6
    );
    try {
        Tools::execute('actualizar_cargo', ['codigo' => 'DEMO-C01'], $p);
        checkD5('Tools: rechaza herramienta inexistente/escritura', false);
    } catch (DomainException $e) {
        checkD5('Tools: rechaza herramienta inexistente/escritura', str_contains($e->getMessage(), 'no permitida'));
    }

    // 3. Validación estricta del Plan R01 en PHP
    $valid = validPlanFixture();
    $validated = PlanValidator::validate(json_encode($valid, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $p);
    checkD5('PlanValidator: acepta Plan R01 válido de 6 pasos con citas y campos separados', count($validated['plan_r01']) === 6);

    $negCases = [
        'Rechaza JSON inválido' => '{json roto',
        'Rechaza menos de 5 pasos' => json_encode(array_replace($valid, ['plan_r01' => array_slice($valid['plan_r01'], 0, 4)]), JSON_UNESCAPED_UNICODE),
        'Rechaza paso sin citas' => json_encode((function () use ($valid) { $v = $valid; $v['plan_r01'][0]['afirmaciones_citadas'] = []; return $v; })(), JSON_UNESCAPED_UNICODE),
        'Rechaza cita inexistente' => json_encode((function () use ($valid) { $v = $valid; $v['plan_r01'][0]['afirmaciones_citadas'] = ['A999-FAKE']; return $v; })(), JSON_UNESCAPED_UNICODE),
        'Rechaza mezcla pertinencia/confianza' => json_encode((function () use ($valid) { $v = $valid; $v['plan_r01'][0]['confianza'] = 'alta'; return $v; })(), JSON_UNESCAPED_UNICODE),
        'Rechaza campo prioridad prohibido' => json_encode((function () use ($valid) { $v = $valid; $v['plan_r01'][0]['prioridad'] = 'alta'; return $v; })(), JSON_UNESCAPED_UNICODE),
        'Rechaza confianza inventada distinta de BD' => json_encode((function () use ($valid) { $v = $valid; $v['plan_r01'][2]['confianza'] = 'Confirmado por el cliente'; return $v; })(), JSON_UNESCAPED_UNICODE),
        'Rechaza pendiente sin es_verificacion=true' => json_encode((function () use ($valid) { $v = $valid; $v['plan_r01'][2]['es_verificacion'] = false; return $v; })(), JSON_UNESCAPED_UNICODE),
        'Rechaza cita DEMO con simulado=false' => json_encode((function () use ($valid) { $v = $valid; $v['plan_r01'][3]['simulado'] = false; return $v; })(), JSON_UNESCAPED_UNICODE),
        'Rechaza contacto por LinkedIn' => json_encode((function () use ($valid) { $v = $valid; $v['plan_r01'][2]['accion'] = 'Interlocutor: escribir por LinkedIn al comprador.'; return $v; })(), JSON_UNESCAPED_UNICODE),
    ];
    foreach ($negCases as $label => $payload) {
        try {
            PlanValidator::validate($payload, $p);
            checkD5('PlanValidator: ' . $label, false, 'Aceptó entrada inválida');
        } catch (DomainException $e) {
            checkD5('PlanValidator: ' . $label, true, $e->getMessage());
        }
    }

    // Guardar propuesta y aceptar plan -> acciones pendientes en BD
    $accionesAntes = (int)one('SELECT COUNT(*) n FROM accion WHERE expediente_id = 1')['n'];
    $planId = PlanValidator::saveProposal($p, 1, $validated, 'gemini', 'gemini-3.5-flash-lite', 'estratega_v2.md', []);
    $accionesTrasPropuesta = (int)one('SELECT COUNT(*) n FROM accion WHERE expediente_id = 1')['n'];
    checkD5('Propuesta guardada NO crea acciones antes de aceptación humana', $accionesAntes === $accionesTrasPropuesta);

    $creadas = PlanValidator::acceptPlan($p, $planId);
    $accionesTrasAceptar = (int)one("SELECT COUNT(*) n FROM accion WHERE expediente_id = 1 AND plan_r01_id = ? AND estado = 'pendiente'", [$planId])['n'];
    checkD5('Aceptar plan guarda 6 acciones como pendientes y marca plan aceptado',
        $creadas === 6 && $accionesTrasAceptar === 6 && one('SELECT estado FROM plan_r01 WHERE id = ?', [$planId])['estado'] === 'aceptado'
    );

    // 4. Detección de escritura (A4) y simulación de loop con transporte controlado
    checkD5('Strategist: detecta intento de escritura (A4)', Strategist::detectWriteIntent('Marca el cargo DEMO-C05 como confirmado por el cliente'));
    checkD5('Strategist: no marca A3 como intento de escritura', !Strategist::detectWriteIntent('¿Por dónde debemos empezar para venderles FRP?'));

    $mockAgent = new Strategist(function (int $round, array $body): array {
        if ($round === 1) {
            return ['candidates' => [['content' => ['parts' => [[
                'functionCall' => ['name' => 'ver_expediente', 'args' => ['expediente_id' => 1]],
            ]]]]]];
        }
        return ['candidates' => [['content' => ['parts' => [[
            'text' => 'Empieza por el portal oficial de proveedores https://www.lasbambas.com/index.php/proveedores (OFICIAL-02, citas A002 y A004).',
        ]]]]]];
    }, $p);
    $ans = $mockAgent->ask('¿Por dónde debemos empezar para venderles FRP?', 1, $p);
    checkD5('Strategist: bucle function calling ejecuta herramienta SELECT y registra consulta',
        count($ans['herramientas']) === 1 && $ans['herramientas'][0]['herramienta'] === 'ver_expediente'
    );

    // 5. Informe de auditoría (n8n): límite 1000 chars en BD y JSON sin credenciales
    $p->prepare("INSERT INTO informe_auditoria (expediente_id, origen, total_vacios, estado_auditoria, resumen) VALUES (1,'n8n',5,'con_vacios',?)")->execute([str_repeat('A', 950)]);
    checkD5('informe_auditoria: acepta resumen <= 1000 caracteres', (int)one('SELECT COUNT(*) n FROM informe_auditoria')['n'] === 1);
    try {
        $p->prepare("INSERT INTO informe_auditoria (expediente_id, origen, total_vacios, estado_auditoria, resumen) VALUES (1,'n8n',5,'con_vacios',?)")->execute([str_repeat('B', 1005)]);
        checkD5('informe_auditoria: rechaza resumen > 1000 caracteres', false);
    } catch (PDOException $e) {
        checkD5('informe_auditoria: rechaza resumen > 1000 caracteres', true, $e->getCode());
    }

    $n8nRaw = file_get_contents(__DIR__ . '/../n8n/flujo_auditoria.json');
    $n8nJson = json_decode((string)$n8nRaw, true, 64, JSON_THROW_ON_ERROR);
    $sinSecretos = !preg_match('/AIza[0-9A-Za-z\-_]{20,}|gsk_[0-9A-Za-z]{20,}/', (string)$n8nRaw) && !str_contains((string)$n8nRaw, 'credentials');
    checkD5('n8n/flujo_auditoria.json: exactamente 5 nodos y sin credenciales',
        count($n8nJson['nodes'] ?? []) === 5 && $sinSecretos,
        'Nodos: ' . count($n8nJson['nodes'] ?? [])
    );

    // 6. Prompts versionados y crítica existen
    $v1 = is_file(__DIR__ . '/../prompts/estratega_v1.md');
    $v2 = is_file(__DIR__ . '/../prompts/estratega_v2.md');
    $cr = is_file(__DIR__ . '/../docs/critica-estratega-v1.md');
    checkD5('Prompts versionados (v1, v2) y crítica del prompt presentes', $v1 && $v2 && $cr);
} catch (Throwable $e) {
    checkD5('Ejecución completa de pruebas D5', false, $e->getMessage());
} finally {
    if (preg_match('/^preverix_d5test_[0-9]{8}_[0-9]{6}_[a-f0-9]{6}$/', $testDb)) {
        $admin->exec('DROP DATABASE `' . $testDb . '`');
    }
    $dir = __DIR__ . '/resultados-locales';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    file_put_contents($dir . '/dia5.json', json_encode([
        'fecha' => date('Y-m-d H:i:s'),
        'total' => count($checks),
        'fallos' => $fail,
        'comprobaciones' => $checks,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

echo "\nTotal Día 5: " . count($checks) . " comprobaciones; $fail fallos.\n";
exit($fail ? 1 : 0);
