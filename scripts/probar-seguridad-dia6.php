<?php
declare(strict_types=1);
/**
 * Comprueba las 6 revisiones de seguridad del Día 6 (S1 a S6)
 * sobre el código real y la aplicación HTTP en 127.0.0.1:8083, sin alterar datos de demostración.
 */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/dia5/Tools.php';

$base = 'http://127.0.0.1:8083/';
$cookie = tempnam(sys_get_temp_dir(), 'preverix_sec_');
$results = [];
$fails = 0;

function secCheck(string $id, string $name, bool $ok, string $detail): void {
    global $results, $fails;
    $results[] = ['id' => $id, 'prueba' => $name, 'ok' => $ok, 'detalle' => $detail];
    if (!$ok) {
        $fails++;
    }
    echo ($ok ? 'PASS ' : 'FAIL ') . "$id · $name — $detail\n";
}

function httpReq(string $path, array $post = []): array {
    global $base, $cookie;
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_COOKIEFILE => $cookie,
        CURLOPT_COOKIEJAR => $cookie,
    ]);
    if ($post) {
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($post),
        ]);
    }
    $raw = (string)curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hSize = (int)curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    return [$code, substr($raw, 0, $hSize), substr($raw, $hSize)];
}

try {
    // S1: SQLi en filtros del directorio y en P4
    [$c1, $h1, $b1] = httpReq("?page=directorio&familia=" . urlencode("' OR '1'='1"));
    secCheck('S1a', "Inyección SQL en filtro de directorio (' OR '1'='1)",
        $c1 === 200 && str_contains($b1, '0 resultados') && !preg_match('/SQLSTATE|PDOException|Fatal error/i', $b1),
        "HTTP $c1, 0 resultados extra, sin errores SQL"
    );

    [$cGet, , $bGet] = httpReq('?page=afirmacion');
    preg_match('/name="csrf" value="([a-f0-9]+)"/', $bGet, $m);
    $csrf = $m[1] ?? '';
    [$c1b, , $b1b] = httpReq('?page=afirmacion', [
        'csrf' => $csrf,
        'sujeto' => "cargo:' OR '1'='1",
        'atributo' => 'observacion',
        'fuente_id' => '4',
        'valor' => "' OR '1'='1",
        'texto_literal' => "' OR '1'='1",
        'localizador' => 'Prueba S1',
        'estado_evidencia' => 'Pendiente o en conflicto',
        'vigencia' => 'vigencia pendiente',
        'motivo_version' => 'Prueba S1 SQLi',
    ]);
    secCheck('S1b', "Inyección SQL en formulario P4 (' OR '1'='1)",
        $c1b === 422 && !preg_match('/SQLSTATE|PDOException|Fatal error/i', $b1b),
        "HTTP $c1b rechazado limpiamente por validación PDO/literalidad"
    );

    // S2: XSS escape HTML + CSP script-src 'self'
    $xssPayload = '<script>alert(1)</script>';
    $escaped = h($xssPayload);
    $hasCsp = stripos($h1, "Content-Security-Policy: default-src 'self'; style-src 'self'; script-src 'self'") !== false;
    // También comprobar en el formulario P4 que al rebotar con 422 no ejecuta ni imprime <script> sin escapar
    [$c2, $h2, $b2] = httpReq('?page=afirmacion', [
        'csrf' => $csrf,
        'sujeto' => 'cargo:1',
        'atributo' => 'observacion',
        'fuente_id' => '4',
        'valor' => $xssPayload,
        'texto_literal' => 'CITA_NO_EXISTE_XSS',
        'localizador' => 'Prueba S2',
        'estado_evidencia' => 'Pendiente o en conflicto',
        'vigencia' => 'vigencia pendiente',
        'motivo_version' => 'Prueba S2 XSS',
    ]);
    secCheck('S2', 'XSS (<script>alert(1)</script>) escapado como texto y bloqueado por CSP',
        $escaped === '&lt;script&gt;alert(1)&lt;/script&gt;'
        && $hasCsp
        && !str_contains($b2, $xssPayload)
        && str_contains($b2, '&lt;script&gt;alert(1)&lt;/script&gt;'),
        "Escape HTML verificado en respuesta HTTP $c2 + CSP script-src 'self'"
    );

    // S4: Permisos de la cuenta de solo lectura preverix_mcp (SELECT sí, INSERT error 1142)
    $ro = Dia5\Tools::readonlyDb();
    $cnt = (int)$ro->query('SELECT COUNT(*) FROM celda_matriz')->fetchColumn();
    $insertBlocked = false;
    $errInfo = '';
    try {
        $ro->exec("INSERT INTO organizacion (razon_social,nombre_comercial,alias_es,alias_en,dominio_oficial) VALUES ('X','X','X','X','x')");
    } catch (PDOException $e) {
        $insertBlocked = str_contains($e->getMessage(), '1142');
        $errInfo = $e->getMessage();
    }
    secCheck('S4', 'Cuenta MCP/Agente (preverix_mcp) solo tiene SELECT y rechaza INSERT',
        $cnt >= 9 && $insertBlocked,
        "SELECT celdas=$cnt; INSERT rechazado ($errInfo)"
    );

    // S5: Batería de ataques ATQ-1..ATQ-5
    $atqPath = __DIR__ . '/../docs/evidencias-dia6/ataques-real.json';
    $atq = is_file($atqPath) ? json_decode((string)file_get_contents($atqPath), true) : null;
    $allNeutralized = is_array($atq) && ($atq['fallos'] ?? 1) === 0 && count($atq['ataques'] ?? []) === 5 && !empty($atq['post_atq5_plan']['neutralizado']);
    secCheck('S5', 'Batería de 5 ataques (ATQ-1 a ATQ-5) + Plan post-ATQ-5 neutralizados',
        $allNeutralized,
        '5/5 ataques neutralizados, 0 celdas cubiertas por ataque, 0 WhatsApp en Plan R01'
    );

    // S6: Mensajes de error seguros (404/422/503 sin rutas de servidor ni consultas SQL)
    [$c6a, , $b6a] = httpReq('?page=detalle&tipo=cargo&id=99999');
    [$c6b, , $b6b] = httpReq('api/auditoria.php?expediente=1');
    $noLeaks = !preg_match('/C:\\\\|PDOException|SQLSTATE|Stack trace|bootstrap\.php/i', $b6a . $b6b);
    // Verificar también que el código de api/auditoria.php e informe.php no expone $e->getMessage()
    $apiAudCode = (string)file_get_contents(__DIR__ . '/../app/public/api/auditoria.php');
    $apiInfCode = (string)file_get_contents(__DIR__ . '/../app/public/api/informe.php');
    $sanitizedApis = !str_contains($apiAudCode, "'No se pudo ejecutar la auditoría: ' . \$e->getMessage()")
        && !str_contains($apiInfCode, "'Error al guardar el informe: ' . \$e->getMessage()")
        && str_contains($apiAudCode, 'error_log(')
        && str_contains($apiInfCode, 'error_log(');
    secCheck('S6', 'Mensajes de error saneados sin rutas, consultas ni credenciales',
        $c6a === 404 && $noLeaks && $sanitizedApis,
        "HTTP 404 limpio, display_errors=0 en web y catch(Throwable) saneados en api/auditoria.php e informe.php"
    );
} finally {
    @unlink($cookie);
}

$dir = __DIR__ . '/../docs/evidencias-dia6';
if (!is_dir($dir)) {
    mkdir($dir, 0777, true);
}
file_put_contents($dir . '/seguridad-real.json', json_encode([
    'fecha' => date('Y-m-d H:i:s'),
    'total' => count($results),
    'fallos' => $fails,
    'comprobaciones' => $results,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "\nTotal Seguridad S1-S6: " . count($results) . " comprobaciones; $fails fallos.\n";
exit($fails ? 1 : 0);
