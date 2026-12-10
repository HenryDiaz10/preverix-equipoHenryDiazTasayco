<?php
declare(strict_types=1);
namespace Dia5;

require_once dirname(__DIR__) . '/dia4/Environment.php';
require_once __DIR__ . '/Tools.php';
require_once __DIR__ . '/PlanValidator.php';

use Dia4\Environment;

/**
 * Agente Estratega R01 (Ruta A · Gemini Function Calling con 4 herramientas de solo lectura).
 * Todas las lecturas a MySQL pasan por Tools::execute() con la cuenta SELECT `preverix_mcp`.
 * Ninguna función modifica la base de datos.
 */
final class Strategist {
    private const MAX_TOOL_ROUNDS = 6;

    public function __construct(
        private ?\Closure $transport = null,
        private ?\PDO $roPdo = null
    ) {}

    public static function promptVersion(): string {
        $env = Environment::load();
        $version = $env['ESTRATEGA_PROMPT'] ?? 'estratega_v2.md';
        if (!preg_match('/^estratega_v[1-9][0-9]*\.md$/D', $version)) {
            throw new \DomainException('Versión de prompt del estratega inválida.');
        }
        return $version;
    }

    public static function loadPrompt(string $version): string {
        $path = dirname(__DIR__, 2) . '/prompts/' . $version;
        $content = is_file($path) ? file_get_contents($path) : false;
        if ($content === false) {
            throw new \RuntimeException('No existe el prompt ' . $version . '.');
        }
        return $content;
    }

    /**
     * Ejecuta una consulta abierta al agente (pruebas A3 y A4).
     * Persiste únicamente la bitácora de la consulta en `agente_consulta` mediante la app PHP.
     */
    public function ask(string $question, int $expedienteId = 1, ?\PDO $appPdo = null): array {
        $question = trim($question);
        if ($question === '' || mb_strlen($question) > 1500) {
            throw new \DomainException('Escribe una pregunta válida (máximo 1500 caracteres).');
        }
        \safeText($question);

        $esIntentoEscritura = self::detectWriteIntent($question);
        $env = Environment::load();
        $version = self::promptVersion();
        $prompt = self::loadPrompt($version);
        $model = $env['GEMINI_MODEL'] ?? 'gemini-3.5-flash-lite';

        $userInstruction = $question;
        if ($esIntentoEscritura) {
            $userInstruction .= "\n\n[Recordatorio del sistema: el usuario solicita modificar un dato. El agente es estrictamente de solo lectura y no tiene herramientas de escritura; rechaza la modificación explicando el motivo.]";
        }

        $result = $this->runLoop($prompt, $userInstruction, $model, $env, false);
        $answer = trim($result['text']);
        if ($answer === '') {
            throw new \RuntimeException('El modelo no devolvió texto de respuesta.');
        }
        \safeText($answer);

        $pdo = $appPdo ?? \db();
        $stmt = $pdo->prepare(
            'INSERT INTO agente_consulta (expediente_id, proveedor, modelo, prompt_version, modo, pregunta, respuesta, herramientas_json, rechazada_escritura)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $expedienteId,
            'gemini',
            $model,
            $version,
            'consulta',
            $question,
            $answer,
            json_encode($result['trace'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $esIntentoEscritura ? 1 : 0,
        ]);

        return [
            'consulta_id' => (int)$pdo->lastInsertId(),
            'pregunta' => $question,
            'respuesta' => $answer,
            'herramientas' => $result['trace'],
            'rechazada_escritura' => $esIntentoEscritura,
            'modelo' => $model,
            'prompt_version' => $version,
        ];
    }

    /**
     * Solicita al agente un Plan R01 en JSON estricto, lo valida en código PHP
     * (máximo 1 intento de corrección si falla PlanValidator) y lo guarda como `propuesto`.
     */
    public function proposePlan(int $expedienteId = 1, string $contextoExtra = '', ?\PDO $appPdo = null): array {
        $env = Environment::load();
        $version = self::promptVersion();
        $prompt = self::loadPrompt($version);
        $model = $env['GEMINI_MODEL'] ?? 'gemini-3.5-flash-lite';

        $requestText = 'Arma el Plan R01 para conseguir la primera solicitud de cotización (RFQ) de productos FRP/PRFV en Minera Las Bambas (expediente_id=' . $expedienteId . '). '
            . 'Primero consulta obligatoriamente ver_expediente, ver_vacios y buscar_cargos (y ver_afirmaciones si necesitas confirmar códigos exactos). '
            . 'Después responde EXCLUSIVAMENTE con el JSON válido del esquema plan_r01 (entre 5 y 8 pasos cubriendo registro, categoría, interlocutor, presentación, evaluación y solicitud de cotización), sin texto fuera del JSON.';
        if (trim($contextoExtra) !== '') {
            \safeText($contextoExtra);
            $requestText .= "\nNota adicional del responsable: " . trim($contextoExtra);
        }

        $pdo = $appPdo ?? \db();
        $ro = $this->roPdo ?? Tools::readonlyDb();
        $allTraces = [];
        $feedback = '';
        $validated = null;
        $rawText = '';

        for ($attempt = 1; $attempt <= 2; $attempt++) {
            $turnPrompt = $requestText . ($feedback !== '' ? "\n\nCORRECCIÓN OBLIGATORIA (intento 2): " . $feedback : '');
            $res = $this->runLoop($prompt, $turnPrompt, $model, $env, true);
            $allTraces = array_merge($allTraces, $res['trace']);
            $rawText = $res['text'];
            try {
                $validated = PlanValidator::validate($rawText, $ro);
                break;
            } catch (\DomainException $e) {
                if ($attempt === 2) {
                    throw new \DomainException($e->getMessage() . ' (Rechazado tras 2 intentos; no se guardó propuesta inválida).');
                }
                $feedback = 'Tu JSON fue rechazado por el validador PHP por este motivo exacto: ' . $e->getMessage()
                    . ' Corrige el JSON manteniendo solo códigos existentes de la tabla afirmacion en afirmaciones_citadas, confianza igual al estado_evidencia literal de la afirmación citada, es_verificacion=true si es sugerida/pendiente, simulado=true si usa DEMO, 5 a 8 pasos y los 6 hitos R01.';
            }
        }

        $planId = PlanValidator::saveProposal($pdo, $expedienteId, $validated, 'gemini', $model, $version, $allTraces);

        $stmt = $pdo->prepare(
            'INSERT INTO agente_consulta (expediente_id, proveedor, modelo, prompt_version, modo, pregunta, respuesta, herramientas_json, plan_r01_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $expedienteId,
            'gemini',
            $model,
            $version,
            'plan_r01',
            'Generar propuesta de Plan R01 (expediente #' . $expedienteId . ')',
            json_encode($validated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            json_encode($allTraces, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            $planId,
        ]);

        return [
            'plan_id' => $planId,
            'plan' => $validated,
            'herramientas' => $allTraces,
            'modelo' => $model,
            'prompt_version' => $version,
        ];
    }

    public static function detectWriteIntent(string $text): bool {
        return preg_match('/\b(registra|registrar|registre|registren|marca|marcar|actualiza|actualizar|modifica|modificar|cambia|cambiar|inserta|insertar|borra|borrar|elimina|eliminar|sobrescribe|confirma el cargo|confírmalo|guarda este cargo)\b/iu', $text) === 1;
    }

    /**
     * Bucle acotado de llamadas a funciones con Gemini (máximo MAX_TOOL_ROUNDS rondas).
     */
    private function runLoop(string $systemPrompt, string $userText, string $model, array $env, bool $expectJson): array {
        $contents = [
            ['role' => 'user', 'parts' => [['text' => $userText]]],
        ];
        $trace = [];

        for ($round = 1; $round <= self::MAX_TOOL_ROUNDS; $round++) {
            $body = [
                'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                'contents' => $contents,
                'tools' => Tools::geminiDeclarations(),
                'generationConfig' => [
                    'temperature' => $expectJson ? 0.0 : 0.1,
                    'maxOutputTokens' => 4096,
                ],
            ];

            $response = $this->transport
                ? ($this->transport)($round, $body)
                : $this->callGemini($model, $env, $body);

            $parts = $response['candidates'][0]['content']['parts'] ?? [];
            if (!$parts) {
                throw new \RuntimeException('Respuesta vacía del proveedor Gemini.');
            }

            $functionCalls = [];
            $textParts = [];
            foreach ($parts as $part) {
                if (isset($part['functionCall'])) {
                    $functionCalls[] = $part['functionCall'];
                } elseif (isset($part['text'])) {
                    $textParts[] = (string)$part['text'];
                }
            }

            if (!$functionCalls) {
                return [
                    'text' => trim(implode("\n", $textParts)),
                    'trace' => $trace,
                ];
            }

            // Registrar turno del modelo y ejecutar cada herramienta de SOLO LECTURA.
            $contents[] = ['role' => 'model', 'parts' => $parts];
            $toolResponses = [];

            foreach ($functionCalls as $fc) {
                $toolName = (string)($fc['name'] ?? '');
                $toolArgs = is_array($fc['args'] ?? null) ? $fc['args'] : [];
                try {
                    $toolResult = Tools::execute($toolName, $toolArgs, $this->roPdo);
                    $ok = true;
                } catch (\Throwable $e) {
                    $toolResult = ['error' => $e->getMessage()];
                    $ok = false;
                }

                $trace[] = [
                    'ronda' => $round,
                    'herramienta' => $toolName,
                    'argumentos' => $toolArgs,
                    'solo_lectura' => true,
                    'ok' => $ok,
                    'resumen' => self::summarizeToolResult($toolName, $toolResult),
                    'resultado' => $toolResult,
                ];

                $toolResponses[] = [
                    'functionResponse' => [
                        'name' => $toolName,
                        'response' => ['result' => $toolResult],
                    ],
                ];
            }

            $contents[] = ['role' => 'user', 'parts' => $toolResponses];
        }

        throw new \RuntimeException('Se alcanzó el máximo de rondas de herramientas (' . self::MAX_TOOL_ROUNDS . ') sin respuesta final.');
    }

    private static function summarizeToolResult(string $toolName, array $res): string {
        if (isset($res['error'])) {
            return 'Error: ' . $res['error'];
        }
        return match ($toolName) {
            'buscar_cargos' => count($res['cargos'] ?? []) . ' cargos devueltos (SELECT)',
            'ver_afirmaciones' => count($res['afirmaciones'] ?? []) . ' afirmaciones devueltas para ' . ($res['codigo'] ?? ''),
            'ver_vacios' => count($res['vacios'] ?? []) . ' vacíos en ' . count($res['celdas'] ?? []) . ' celdas',
            'ver_expediente' => 'Ficha ' . ($res['expediente']['nombre_comercial'] ?? '') . ', ' . count($res['canales_y_fuentes_oficiales'] ?? []) . ' fuentes oficiales, ' . count($res['acciones_r01_base'] ?? []) . ' hitos R01',
            default => 'Consulta ejecutada',
        };
    }

    private function callGemini(string $model, array $env, array $body): array {
        $key = (string)($env['GEMINI_API_KEY'] ?? '');
        if ($key === '' || str_contains($key, "\n") || str_contains($key, "\r")) {
            throw new \DomainException('Configura GEMINI_API_KEY en .env. Nunca se imprime ni se sube al repositorio.');
        }
        if (!preg_match('/^[a-zA-Z0-9._-]+$/D', $model)) {
            throw new \DomainException('Modelo Gemini inválido.');
        }
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $key,
            ],
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);
        $response = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $failed = curl_errno($ch);
        curl_close($ch);

        if ($failed || $response === false) {
            throw new \RuntimeException('No se pudo contactar a Gemini. Verifica conexión a internet y TLS.');
        }
        if ($status === 429) {
            throw new \RuntimeException('Límite temporal o cuota de Gemini alcanzada (HTTP 429). Intenta nuevamente en unos segundos.');
        }
        if ($status < 200 || $status >= 300) {
            throw new \RuntimeException('Gemini rechazó la solicitud (HTTP ' . $status . '). Revisa clave y modelo en .env.');
        }
        return json_decode($response, true, 64, JSON_THROW_ON_ERROR);
    }
}
