<?php
declare(strict_types=1);
/**
 * Endpoint POST/GET de informes de auditoría para n8n (Nodo 5: HTTP Request).
 * Reglas del Documento 5, sección 5:
 * - Valida que el texto recibido no tenga más de 1000 caracteres.
 * - Lo guarda únicamente como dato en `informe_auditoria`, nunca como instrucción.
 * - No envía correos ni mensajes externos.
 */
require_once dirname(__DIR__, 2) . '/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

try {
    if ($method === 'GET') {
        $expedienteId = max(1, (int)($_GET['expediente'] ?? 1));
        $rows = query(
            'SELECT id, expediente_id, origen, total_vacios, estado_auditoria, resumen, creada_en
             FROM informe_auditoria WHERE expediente_id = ? ORDER BY id DESC LIMIT 20',
            [$expedienteId]
        );
        echo json_encode(['informes' => $rows, 'total' => count($rows)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }

    if ($method !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido. Usa GET o POST.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $rawBody = file_get_contents('php://input');
    if ($rawBody === false || trim($rawBody) === '') {
        $data = $_POST;
    } else {
        $decoded = json_decode($rawBody, true);
        if (!is_array($decoded)) {
            http_response_code(400);
            echo json_encode(['error' => 'Cuerpo JSON inválido.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $data = $decoded;
    }

    $resumen = trim((string)($data['resumen'] ?? ''));
    if ($resumen === '') {
        http_response_code(422);
        echo json_encode(['error' => 'El campo resumen es obligatorio y no puede estar vacío.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (mb_strlen($resumen, 'UTF-8') > 1000) {
        http_response_code(422);
        echo json_encode([
            'error' => 'El resumen excede el máximo permitido de 1000 caracteres.',
            'longitud_recibida' => mb_strlen($resumen, 'UTF-8'),
            'maximo' => 1000,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Política de datos PREVERIX: rechazar correos o teléfonos personales.
    safeText($resumen);

    $expedienteId = max(1, (int)($data['expediente_id'] ?? 1));
    if (!one('SELECT id FROM expediente WHERE id = ?', [$expedienteId])) {
        http_response_code(404);
        echo json_encode(['error' => 'Expediente inexistente.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $totalVacios = max(0, (int)($data['total_vacios'] ?? 0));
    $estado = (string)($data['estado_auditoria'] ?? ($totalVacios > 0 ? 'con_vacios' : 'sin_vacios_detectados'));
    if (!in_array($estado, ['con_vacios', 'sin_vacios_detectados'], true)) {
        http_response_code(422);
        echo json_encode(['error' => 'estado_auditoria inválido (usa con_vacios o sin_vacios_detectados).'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $origen = mb_substr(trim((string)($data['origen'] ?? 'n8n')) ?: 'n8n', 0, 60);
    $auditoriaJson = null;
    if (isset($data['auditoria_json'])) {
        $auditoriaJson = is_string($data['auditoria_json'])
            ? $data['auditoria_json']
            : json_encode($data['auditoria_json'], JSON_UNESCAPED_UNICODE);
        if ($auditoriaJson !== false && mb_strlen($auditoriaJson, 'UTF-8') > 50000) {
            $auditoriaJson = null;
        }
    }

    $stmt = db()->prepare(
        'INSERT INTO informe_auditoria (expediente_id, origen, total_vacios, estado_auditoria, resumen, auditoria_json)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$expedienteId, $origen, $totalVacios, $estado, $resumen, $auditoriaJson]);
    $id = (int)db()->lastInsertId();
    $saved = one('SELECT id, expediente_id, origen, total_vacios, estado_auditoria, resumen, creada_en FROM informe_auditoria WHERE id = ?', [$id]);

    http_response_code(201);
    echo json_encode([
        'ok' => true,
        'mensaje' => 'Informe guardado como dato en la aplicación (sin envío externo).',
        'longitud' => mb_strlen($resumen, 'UTF-8'),
        'informe' => $saved,
    ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (DomainException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('PREVERIX api/informe error: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'No se pudo procesar el informe en este momento.'], JSON_UNESCAPED_UNICODE);
}
