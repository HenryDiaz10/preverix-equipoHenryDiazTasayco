<?php
declare(strict_types=1);
/**
 * Endpoint GET de solo lectura para n8n (Nodo 2: HTTP Request).
 * Devuelve el JSON determinista del auditor de vacíos usando la cuenta MySQL SELECT.
 */
require_once dirname(__DIR__, 2) . '/bootstrap.php';
require_once dirname(__DIR__, 2) . '/dia5/Tools.php';
require_once dirname(__DIR__, 2) . '/dia5/Auditor.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido. Usa GET.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $expedienteId = max(1, (int)($_GET['expediente'] ?? 1));
    $simular = (($_GET['simular'] ?? '') === '1');
    $pdo = Dia5\Tools::readonlyDb();
    $resultado = Dia5\Auditor::auditar($pdo, $expedienteId, $simular);
    echo json_encode($resultado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
    error_log('PREVERIX api/auditoria error: ' . $e->getMessage());
    http_response_code(503);
    echo json_encode(['error' => 'Servicio de auditoría temporalmente no disponible.'], JSON_UNESCAPED_UNICODE);
}
