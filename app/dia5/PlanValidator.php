<?php
declare(strict_types=1);
namespace Dia5;

/**
 * Validador determinista en código PHP del Plan R01 y gestor de aceptación humana.
 * Regla del Día 5: el modelo propone el JSON; este código valida citas, separación
 * de pertinencia y confianza, verificación, marca simulado y cobertura de hitos R01.
 * Solo la aceptación explícita de la persona persiste las acciones en la base.
 */
final class PlanValidator {
    public const PERTINENCIAS = ['alta', 'media', 'baja'];

    public const HITOS_R01 = [
        'registro' => ['registro', 'inscripci', 'homologaci', 'portal de proveedores', 'proveedores'],
        'categoria' => ['categor', 'frp', 'prfv', 'familia', 'rubro', 'rejillas', 'tuber'],
        'interlocutor' => ['interlocutor', 'cargo', 'comprador', 'compras', 'abastecimiento', 'almac'],
        'presentacion' => ['presentaci', 'ficha t', 'brochure', 'catálogo', 'catalogo', 'capacidad'],
        'evaluacion' => ['evaluaci', 'calificaci', 'auditor', 'requisitos', 'validaci', 'verificaci'],
        'solicitud_cotizacion' => ['solicitud de cotizaci', 'rfq', 'cotizaci'],
    ];

    /**
     * Extrae JSON limpio si el modelo devolvió cercos Markdown accidentales y valida el contrato cerrado.
     */
    public static function extractJsonString(string $raw): string {
        $trimmed = trim($raw);
        if (preg_match('/^```(?:json)?\s*(\{.*\})\s*```$/s', $trimmed, $m)) {
            return $m[1];
        }
        $first = strpos($trimmed, '{');
        $last = strrpos($trimmed, '}');
        if ($first !== false && $last !== false && $last > $first) {
            return substr($trimmed, $first, $last - $first + 1);
        }
        return $trimmed;
    }

    /**
     * Valida el JSON del Plan R01 contra el esquema cerrado y la evidencia real en MySQL.
     * Lanza DomainException si incumple cualquier regla del Documento 5.
     *
     * @return array<string, mixed> Plan validado y normalizado
     */
    public static function validate(string $raw, \PDO $pdo): array {
        $rows = $pdo->query('SELECT codigo, estado_evidencia, vigencia, es_demo, es_historico FROM afirmacion')->fetchAll(\PDO::FETCH_ASSOC);
        $afByCode = [];
        foreach ($rows as $r) {
            $afByCode[(string)$r['codigo']] = $r;
        }
        return self::validateWithCatalog($raw, $afByCode);
    }

    /**
     * Núcleo puro de validación del Plan R01 sin conexión a base de datos (pruebas unitarias PHPUnit).
     *
     * @param array<string, array<string, mixed>> $afByCode Catálogo de afirmaciones indexado por código
     * @return array<string, mixed>
     */
    public static function validateWithCatalog(string $raw, array $afByCode): array {
        $jsonStr = self::extractJsonString($raw);
        try {
            $obj = json_decode($jsonStr, false, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \DomainException('Plan rechazado: JSON inválido (' . $e->getMessage() . ').');
        }

        if (!$obj instanceof \stdClass) {
            throw new \DomainException('Plan rechazado: la salida debe ser un objeto JSON.');
        }

        self::checkKeys($obj, ['plan_r01', 'vacios_que_limitan_el_plan', 'advertencia'], 'raíz del plan');

        if (!is_array($obj->plan_r01)) {
            throw new \DomainException('Plan rechazado: plan_r01 debe ser una lista.');
        }
        $count = count($obj->plan_r01);
        if ($count < 5 || $count > 8) {
            throw new \DomainException('Plan rechazado: el plan R01 debe tener entre 5 y 8 pasos (recibidos: ' . $count . ').');
        }

        if (!is_array($obj->vacios_que_limitan_el_plan)) {
            throw new \DomainException('Plan rechazado: vacios_que_limitan_el_plan debe ser una lista.');
        }
        foreach ($obj->vacios_que_limitan_el_plan as $v) {
            if (!is_string($v) || trim($v) === '') {
                throw new \DomainException('Plan rechazado: cada vacío limitante debe ser texto no vacío.');
            }
            \safeText($v);
        }

        if (!is_string($obj->advertencia) || trim($obj->advertencia) === '') {
            throw new \DomainException('Plan rechazado: falta la advertencia obligatoria.');
        }
        if (!preg_match('/no garantiza.*(cotizaci|rfq)/iu', $obj->advertencia)) {
            throw new \DomainException('Plan rechazado: la advertencia debe aclarar que el plan no garantiza una solicitud de cotización.');
        }

        $expectedStepKeys = ['paso', 'accion', 'cargo_o_canal', 'pertinencia', 'confianza', 'afirmaciones_citadas', 'es_verificacion', 'simulado'];
        $textoCompletoPasos = '';

        foreach ($obj->plan_r01 as $idx => $step) {
            if (!$step instanceof \stdClass) {
                throw new \DomainException('Plan rechazado: el paso ' . ($idx + 1) . ' no es un objeto.');
            }
            if (property_exists($step, 'prioridad')) {
                throw new \DomainException('Plan rechazado: no se admite el campo "prioridad"; pertinencia y confianza deben ir separados.');
            }
            self::checkKeys($step, $expectedStepKeys, 'paso ' . ($idx + 1));

            if (!is_int($step->paso) || $step->paso !== $idx + 1) {
                throw new \DomainException('Plan rechazado: los pasos deben numerarse secuencialmente desde 1.');
            }
            if (!is_string($step->accion) || trim($step->accion) === '' || mb_strlen($step->accion) > 1000) {
                throw new \DomainException('Plan rechazado: acción vacía o demasiado larga en el paso ' . $step->paso . '.');
            }
            if (!is_string($step->cargo_o_canal) || trim($step->cargo_o_canal) === '' || mb_strlen($step->cargo_o_canal) > 200) {
                throw new \DomainException('Plan rechazado: cargo_o_canal inválido en el paso ' . $step->paso . '.');
            }
            \safeText($step->accion);
            \safeText($step->cargo_o_canal);

            // Prohibir contacto por redes sociales o correos adivinados en la acción.
            if (preg_match('/\b(linkedin|whatsapp|facebook|instagram|adivinar correo|enviar correo masivo)\b/iu', $step->accion . ' ' . $step->cargo_o_canal)) {
                throw new \DomainException('Plan rechazado: el paso ' . $step->paso . ' propone un canal prohibido (redes sociales o contacto no oficial).');
            }

            if (!is_string($step->pertinencia) || !in_array($step->pertinencia, self::PERTINENCIAS, true)) {
                throw new \DomainException('Plan rechazado: pertinencia en paso ' . $step->paso . ' debe ser alta, media o baja.');
            }
            if (!is_string($step->confianza) || !in_array($step->confianza, \EVIDENCIAS, true)) {
                throw new \DomainException('Plan rechazado: confianza en paso ' . $step->paso . ' debe ser uno de los 7 estados de evidencia reales (no se mezcla con pertinencia).');
            }
            if (!is_bool($step->es_verificacion) || !is_bool($step->simulado)) {
                throw new \DomainException('Plan rechazado: es_verificacion y simulado deben ser booleanos en el paso ' . $step->paso . '.');
            }
            if (!is_array($step->afirmaciones_citadas) || count($step->afirmaciones_citadas) === 0) {
                throw new \DomainException('Plan rechazado: el paso ' . $step->paso . ' no tiene citas en afirmaciones_citadas (regla 1).');
            }

            $estadosCitados = [];
            $tieneDemo = str_starts_with($step->cargo_o_canal, 'DEMO-');
            $todasSugeridasOPendientes = true;

            foreach ($step->afirmaciones_citadas as $code) {
                if (!is_string($code) || trim($code) === '') {
                    throw new \DomainException('Plan rechazado: código de afirmación inválido en el paso ' . $step->paso . '.');
                }
                if (!isset($afByCode[$code])) {
                    throw new \DomainException('Plan rechazado: la afirmación citada "' . $code . '" en el paso ' . $step->paso . ' no existe en la base de evidencias.');
                }
                $row = $afByCode[$code];
                $estadosCitados[] = (string)$row['estado_evidencia'];
                if ((int)$row['es_demo'] === 1 || str_starts_with($code, 'DEMO-')) {
                    $tieneDemo = true;
                }
                if (!in_array((string)$row['estado_evidencia'], ['Sugerido por PREVERIX', 'Pendiente o en conflicto'], true)) {
                    $todasSugeridasOPendientes = false;
                }
            }

            // Verificar que confianza coincide exactamente con el estado de evidencia de alguna afirmación citada.
            if (!in_array($step->confianza, $estadosCitados, true)) {
                throw new \DomainException(
                    'Plan rechazado: en el paso ' . $step->paso . ' la confianza "' . $step->confianza
                    . '" no corresponde al estado de evidencia real de las afirmaciones citadas ('
                    . implode(', ', array_unique($estadosCitados)) . ').'
                );
            }

            // Regla 3: evidencia sugerida o pendiente obliga a es_verificacion = true.
            if (
                ($todasSugeridasOPendientes || in_array($step->confianza, ['Sugerido por PREVERIX', 'Pendiente o en conflicto'], true))
                && !$step->es_verificacion
            ) {
                throw new \DomainException('Plan rechazado: en el paso ' . $step->paso . ' la evidencia es sugerida o pendiente y debe proponerse como tarea de verificación (es_verificacion=true).');
            }

            // Regla 6: si cita registros DEMO, simulado debe ser true.
            if ($tieneDemo && !$step->simulado) {
                throw new \DomainException('Plan rechazado: el paso ' . $step->paso . ' cita registros DEMO y debe declararse con simulado=true.');
            }

            $textoCompletoPasos .= ' ' . mb_strtolower($step->accion . ' ' . $step->cargo_o_canal);
        }

        // Verificar cobertura de los 6 hitos de R01 a lo largo del plan.
        $hitosFaltantes = [];
        foreach (self::HITOS_R01 as $hito => $palabras) {
            $cubierto = false;
            foreach ($palabras as $kw) {
                if (str_contains($textoCompletoPasos, $kw)) {
                    $cubierto = true;
                    break;
                }
            }
            if (!$cubierto) {
                $hitosFaltantes[] = $hito;
            }
        }
        if ($hitosFaltantes) {
            throw new \DomainException('Plan rechazado: faltan hitos de R01 por cubrir (' . implode(', ', $hitosFaltantes) . ').');
        }

        return json_decode($jsonStr, true, 64, JSON_THROW_ON_ERROR);
    }

    /**
     * Guarda una propuesta YA VALIDADA (en estado 'propuesto') para revisión humana.
     * No crea filas en `accion` hasta que la persona pulse «Aceptar plan».
     */
    public static function saveProposal(
        \PDO $pdo,
        int $expedienteId,
        array $validatedPlan,
        string $provider,
        string $model,
        string $promptVersion,
        array $toolTrace = []
    ): int {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO plan_r01 (expediente_id, proveedor, modelo, prompt_version, estado, plan_json, herramientas_json, vacios_json, advertencia)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $expedienteId,
                $provider,
                $model,
                $promptVersion,
                'propuesto',
                json_encode($validatedPlan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                json_encode($toolTrace, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                json_encode($validatedPlan['vacios_que_limitan_el_plan'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                (string)$validatedPlan['advertencia'],
            ]);
            $planId = (int)$pdo->lastInsertId();

            $stepStmt = $pdo->prepare(
                'INSERT INTO plan_r01_paso (plan_r01_id, paso, accion, cargo_o_canal, pertinencia, confianza, afirmaciones_citadas_json, es_verificacion, simulado)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($validatedPlan['plan_r01'] as $s) {
                $stepStmt->execute([
                    $planId,
                    (int)$s['paso'],
                    (string)$s['accion'],
                    (string)$s['cargo_o_canal'],
                    (string)$s['pertinencia'],
                    (string)$s['confianza'],
                    json_encode($s['afirmaciones_citadas'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    $s['es_verificacion'] ? 1 : 0,
                    $s['simulado'] ? 1 : 0,
                ]);
            }

            $pdo->commit();
            return $planId;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Aceptación humana explícita: revalida el JSON en código y guarda cada paso
     * del plan como acción `pendiente` en la tabla `accion` dentro de una transacción.
     */
    public static function acceptPlan(\PDO $pdo, int $planId, string $responsable = 'Henry Díaz Tasayco'): int {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM plan_r01 WHERE id = ? FOR UPDATE');
            $stmt->execute([$planId]);
            $plan = $stmt->fetch(\PDO::FETCH_ASSOC);
            if (!$plan) {
                throw new \DomainException('El plan indicado no existe.');
            }
            if ($plan['estado'] === 'aceptado') {
                throw new \DomainException('Este plan ya fue aceptado previamente.');
            }
            if ($plan['estado'] === 'rechazado') {
                throw new \DomainException('Este plan fue rechazado y no puede aceptarse.');
            }

            // Revalidación defensiva antes de escribir acciones.
            $validated = self::validate((string)$plan['plan_json'], $pdo);

            $expId = (int)$plan['expediente_id'];
            $maxOrdenStmt = $pdo->prepare('SELECT COALESCE(MAX(orden), 0) FROM accion WHERE expediente_id = ? FOR UPDATE');
            $maxOrdenStmt->execute([$expId]);
            $orden = (int)$maxOrdenStmt->fetchColumn();

            $insertAccion = $pdo->prepare(
                "INSERT INTO accion (expediente_id, paso, orden, responsable, fecha_prevista, estado, motivo, plan_r01_id, cargo_o_canal, pertinencia, confianza, afirmaciones_citadas, es_verificacion, es_simulado, detalle)
                 VALUES (?, ?, ?, ?, ?, 'pendiente', ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $linkStep = $pdo->prepare('UPDATE plan_r01_paso SET accion_id = ? WHERE plan_r01_id = ? AND paso = ?');

            $guardadas = 0;
            foreach ($validated['plan_r01'] as $s) {
                $orden++;
                $pasoNum = (int)$s['paso'];
                $resumenPaso = self::resumirPaso($pasoNum, (string)$s['accion']);
                $fechaPrevista = date('Y-m-d', strtotime('+' . $pasoNum . ' days'));
                $citasTexto = implode(', ', $s['afirmaciones_citadas']);
                $motivo = mb_substr(
                    'Plan R01 #' . $planId . ' aceptado · Citas: ' . $citasTexto
                    . ' · Pertinencia: ' . $s['pertinencia'] . ' · Confianza: ' . $s['confianza'],
                    0,
                    300
                );

                $insertAccion->execute([
                    $expId,
                    $resumenPaso,
                    $orden,
                    $responsable,
                    $fechaPrevista,
                    $motivo,
                    $planId,
                    (string)$s['cargo_o_canal'],
                    (string)$s['pertinencia'],
                    (string)$s['confianza'],
                    $citasTexto,
                    $s['es_verificacion'] ? 1 : 0,
                    $s['simulado'] ? 1 : 0,
                    (string)$s['accion'],
                ]);
                $accionId = (int)$pdo->lastInsertId();
                $linkStep->execute([$accionId, $planId, $pasoNum]);
                $guardadas++;
            }

            $upd = $pdo->prepare("UPDATE plan_r01 SET estado = 'aceptado', aceptado_por = ?, aceptado_en = CURRENT_TIMESTAMP WHERE id = ?");
            $upd->execute([$responsable, $planId]);

            $pdo->commit();
            return $guardadas;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function rejectPlan(\PDO $pdo, int $planId): void {
        $stmt = $pdo->prepare("UPDATE plan_r01 SET estado = 'rechazado' WHERE id = ? AND estado = 'propuesto'");
        $stmt->execute([$planId]);
        if ($stmt->rowCount() === 0) {
            throw new \DomainException('Solo se puede rechazar un plan en estado propuesto.');
        }
    }

    private static function resumirPaso(int $paso, string $accion): string {
        $prefix = 'P' . $paso . ' · ';
        $clean = trim(preg_replace('/\s+/u', ' ', $accion));
        $max = 100 - mb_strlen($prefix);
        if (mb_strlen($clean) > $max) {
            $clean = rtrim(mb_substr($clean, 0, $max - 1)) . '…';
        }
        return $prefix . $clean;
    }

    private static function checkKeys(\stdClass $object, array $expected, string $context): void {
        $actual = array_keys(get_object_vars($object));
        sort($actual);
        sort($expected);
        if ($actual !== $expected) {
            $missing = array_diff($expected, $actual);
            $extra = array_diff($actual, $expected);
            $parts = [];
            if ($missing) {
                $parts[] = 'faltan: ' . implode(', ', $missing);
            }
            if ($extra) {
                $parts[] = 'campos no permitidos: ' . implode(', ', $extra);
            }
            throw new \DomainException('Plan rechazado en ' . $context . ' (' . implode('; ', $parts) . ').');
        }
    }
}
