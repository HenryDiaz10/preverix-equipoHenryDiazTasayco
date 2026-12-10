<?php
declare(strict_types=1);
namespace Dia5;

/**
 * Auditor determinista de vacíos de la matriz 3×3 (D0 sección F).
 * Regla del Día 5: 100 % en código PHP; nunca llama a ningún modelo de IA
 * ni declara cobertura total.
 */
final class Auditor {
    public const ESTADO_NO_APLICA = 'No aplica';
    public const ESTADO_SIN_EVIDENCIA = 'Sin evidencia';
    public const ESTADO_SOLO_SUGERIDA = 'Solo sugerida';
    public const ESTADO_EVIDENCIA_PARCIAL = 'Evidencia parcial';
    public const ESTADO_CON_EVIDENCIA_CLIENTE = 'Con evidencia del cliente';

    public const ESTADOS = [
        self::ESTADO_NO_APLICA,
        self::ESTADO_SIN_EVIDENCIA,
        self::ESTADO_SOLO_SUGERIDA,
        self::ESTADO_EVIDENCIA_PARCIAL,
        self::ESTADO_CON_EVIDENCIA_CLIENTE,
    ];

    /** Frase textual obligatoria cuando ninguna celda tiene vacíos (Documento 5, sección 3). */
    public const FRASE_CIERRE_SIN_VACIOS = 'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos';

    public const FAMILIAS_MATRIZ = [
        'Dirección de la cadena de suministro',
        'Compras de bienes',
        'Materiales y almacenes',
    ];

    public const NIVELES_MATRIZ = [
        'Gerencia',
        'Jefatura/superintendencia',
        'Profesional',
    ];

    /**
     * Clasifica una celda en exactamente uno de los cinco estados normativos (código puro).
     *
     * @param bool $aplicable Si la celda aplica en la matriz del D0
     * @param array<int, array<string, mixed>> $afirmacionesVigentes Afirmaciones actuales (es_historico=0 y vigencia<>'histórico') de cargos de esa celda
     */
    public static function clasificarCelda(bool $aplicable, array $afirmacionesVigentes): string {
        if (!$aplicable) {
            return self::ESTADO_NO_APLICA;
        }
        if (count($afirmacionesVigentes) === 0) {
            return self::ESTADO_SIN_EVIDENCIA;
        }

        $tieneEvidenciaClienteVigente = false;
        $todasSugeridasOPendientes = true;

        foreach ($afirmacionesVigentes as $a) {
            $estado = (string)($a['estado_evidencia'] ?? '');
            $vigencia = (string)($a['vigencia'] ?? '');

            if (
                in_array($estado, ['Confirmado por el cliente', 'Corroborado por fuentes independientes'], true)
                && $vigencia === 'vigente con evidencia'
            ) {
                $tieneEvidenciaClienteVigente = true;
            }

            if (!in_array($estado, ['Sugerido por PREVERIX', 'Pendiente o en conflicto'], true)) {
                $todasSugeridasOPendientes = false;
            }
        }

        if ($tieneEvidenciaClienteVigente) {
            return self::ESTADO_CON_EVIDENCIA_CLIENTE;
        }
        if ($todasSugeridasOPendientes) {
            return self::ESTADO_SOLO_SUGERIDA;
        }
        return self::ESTADO_EVIDENCIA_PARCIAL;
    }

    /**
     * Ejecuta la auditoría completa sobre una conexión PDO (admite cuenta SELECT de solo lectura).
     */
    public static function auditar(\PDO $pdo, int $expedienteId = 1, bool $simularTodasCubiertas = false): array {
        $stmt = $pdo->prepare('SELECT id, codigo, familia, nivel, prioridad, aplicable, estado_investigacion, consulta_es, consulta_en FROM celda_matriz WHERE expediente_id = ? ORDER BY id');
        $stmt->execute([$expedienteId]);
        $celdasDb = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $cargosStmt = $pdo->query('SELECT id, codigo, titulo_original, idioma_original, traduccion_es, familia, nivel, es_demo FROM cargo ORDER BY id');
        $cargosAll = $cargosStmt->fetchAll(\PDO::FETCH_ASSOC);

        $afStmt = $pdo->query(
            "SELECT a.id, a.codigo, a.cargo_id, a.atributo, a.valor, a.estado_evidencia, a.vigencia, a.fecha_dato, a.es_demo, f.codigo AS fuente_codigo, f.titulo AS fuente_titulo
             FROM afirmacion a
             JOIN fuente f ON f.id = a.fuente_id
             WHERE a.cargo_id IS NOT NULL AND a.es_historico = 0
             ORDER BY a.id"
        );
        $afAll = $afStmt->fetchAll(\PDO::FETCH_ASSOC);

        return self::evaluarDesdeDatos($celdasDb, $cargosAll, $afAll, $expedienteId, $simularTodasCubiertas);
    }

    /**
     * Núcleo determinista sin dependencia de base de datos (permite pruebas unitarias puras en PHPUnit).
     *
     * @param array<int, array<string, mixed>> $celdasDb
     * @param array<int, array<string, mixed>> $cargosAll
     * @param array<int, array<string, mixed>> $afAll
     */
    public static function evaluarDesdeDatos(
        array $celdasDb,
        array $cargosAll,
        array $afAll,
        int $expedienteId = 1,
        bool $simularTodasCubiertas = false
    ): array {

        $afPorCargo = [];
        foreach ($afAll as $af) {
            $afPorCargo[(int)$af['cargo_id']][] = $af;
        }

        $celdasSalida = [];
        $vacios = [];
        $conteos = [
            'celdas_recibidas' => count($celdasDb),
            'celdas_no_aplica' => 0,
            'celdas_con_evidencia_cliente' => 0,
            'celdas_evidencia_parcial' => 0,
            'celdas_solo_sugerida' => 0,
            'celdas_sin_evidencia' => 0,
            'celdas_con_vacio' => 0,
        ];

        foreach ($celdasDb as $celda) {
            $familia = (string)$celda['familia'];
            $nivel = (string)$celda['nivel'];
            $aplicable = ((int)$celda['aplicable']) === 1;

            $cargosCelda = array_values(array_filter(
                $cargosAll,
                static fn(array $c): bool => $c['familia'] === $familia && $c['nivel'] === $nivel
            ));

            $afTotalesCelda = [];
            $afVigentesCelda = [];
            $afHistoricasVigencia = 0;
            $tieneSimulados = false;

            foreach ($cargosCelda as $c) {
                if ((int)$c['es_demo'] === 1) {
                    $tieneSimulados = true;
                }
                foreach ($afPorCargo[(int)$c['id']] ?? [] as $af) {
                    $afTotalesCelda[] = $af;
                    if ((int)$af['es_demo'] === 1) {
                        $tieneSimulados = true;
                    }
                    if ($af['vigencia'] === 'histórico') {
                        $afHistoricasVigencia++;
                    } else {
                        $afVigentesCelda[] = $af;
                    }
                }
            }

            if ($simularTodasCubiertas && $aplicable) {
                $estado = self::ESTADO_CON_EVIDENCIA_CLIENTE;
            } else {
                $estado = self::clasificarCelda($aplicable, $afVigentesCelda);
            }

            match ($estado) {
                self::ESTADO_NO_APLICA => $conteos['celdas_no_aplica']++,
                self::ESTADO_CON_EVIDENCIA_CLIENTE => $conteos['celdas_con_evidencia_cliente']++,
                self::ESTADO_EVIDENCIA_PARCIAL => $conteos['celdas_evidencia_parcial']++,
                self::ESTADO_SOLO_SUGERIDA => $conteos['celdas_solo_sugerida']++,
                self::ESTADO_SIN_EVIDENCIA => $conteos['celdas_sin_evidencia']++,
            };

            $esVacio = in_array($estado, [
                self::ESTADO_SIN_EVIDENCIA,
                self::ESTADO_SOLO_SUGERIDA,
                self::ESTADO_EVIDENCIA_PARCIAL,
            ], true);

            $motivo = null;
            $tareaCorrectiva = null;
            $codigosAf = array_values(array_map(static fn(array $a): string => (string)$a['codigo'], $afTotalesCelda));

            if ($esVacio) {
                $conteos['celdas_con_vacio']++;
                $motivo = self::construirMotivo($estado, $cargosCelda, $afVigentesCelda, $afHistoricasVigencia);
                $tareaCorrectiva = self::construirTareaCorrectiva($celda, $estado);
                $vacios[] = [
                    'celda' => (string)$celda['codigo'],
                    'familia' => $familia,
                    'nivel' => $nivel,
                    'prioridad' => (string)$celda['prioridad'],
                    'estado' => $estado,
                    'motivo' => $motivo,
                    'tarea_correctiva' => $tareaCorrectiva,
                    'consultas_d0' => [
                        'es' => $celda['consulta_es'],
                        'en' => $celda['consulta_en'],
                    ],
                    'afirmaciones_revisadas' => $codigosAf,
                ];
            }

            $cargosResumen = [];
            foreach ($cargosCelda as $c) {
                $afs = $afPorCargo[(int)$c['id']] ?? [];
                $cargosResumen[] = [
                    'id' => (int)$c['id'],
                    'codigo' => (string)$c['codigo'],
                    'titulo_original' => (string)$c['titulo_original'],
                    'idioma_original' => (string)$c['idioma_original'],
                    'traduccion_es' => $c['traduccion_es'],
                    'es_demo' => ((int)$c['es_demo']) === 1,
                    'total_afirmaciones' => count($afs),
                    'estados' => array_values(array_unique(array_map(static fn(array $a): string => (string)$a['estado_evidencia'], $afs))),
                ];
            }

            $celdasSalida[] = [
                'id' => (int)$celda['id'],
                'celda' => (string)$celda['codigo'],
                'familia' => $familia,
                'nivel' => $nivel,
                'prioridad' => (string)$celda['prioridad'],
                'aplicable' => $aplicable,
                'estado' => $estado,
                'es_vacio' => $esVacio,
                'total_cargos' => count($cargosCelda),
                'total_afirmaciones' => count($afTotalesCelda),
                'afirmaciones_vigentes' => count($afVigentesCelda),
                'tiene_simulados' => $tieneSimulados,
                'consulta_es' => $celda['consulta_es'],
                'consulta_en' => $celda['consulta_en'],
                'motivo' => $motivo,
                'tarea_correctiva' => $tareaCorrectiva,
                'cargos' => $cargosResumen,
            ];
        }

        $mensajeCierre = count($vacios) === 0
            ? self::FRASE_CIERRE_SIN_VACIOS
            : sprintf(
                'Se detectaron %d vacíos en las %d celdas evaluadas. Completar estas tareas no implica cobertura exhaustiva de la organización.',
                count($vacios),
                count($celdasDb)
            );

        return [
            'contrato_version' => '1.0',
            'expediente_id' => $expedienteId,
            'fecha_auditoria' => date('Y-m-d H:i:s'),
            'zona_horaria' => 'America/Lima',
            'simulacion_cobertura' => $simularTodasCubiertas,
            'matriz_completa' => count($celdasDb) === 9,
            'cobertura_total' => false,
            'mensaje_cierre' => $mensajeCierre,
            'avance_matriz' => $conteos,
            'celdas' => $celdasSalida,
            'vacios' => $vacios,
            'limitaciones' => [
                'El auditor se ejecuta exclusivamente en código sobre las fuentes registradas; no usa IA para clasificar celdas.',
                'Ningún resultado del auditor demuestra cobertura total ni inexistencia de otros cargos en Minera Las Bambas.',
            ],
        ];
    }

    private static function construirMotivo(string $estado, array $cargos, array $afVigentes, int $afHistoricas): string {
        if ($estado === self::ESTADO_SIN_EVIDENCIA) {
            if (count($cargos) === 0) {
                return 'No existen cargos ni afirmaciones vigentes registrados para esta familia y nivel.';
            }
            if ($afHistoricas > 0) {
                return 'Las afirmaciones registradas en esta celda tienen vigencia «histórico»; ninguna afirmación vigente respalda actualmente un cargo de esta celda.';
            }
            return 'Ninguna afirmación vigente apunta a un cargo de esta familia y nivel.';
        }

        if ($estado === self::ESTADO_SOLO_SUGERIDA) {
            $estados = implode(', ', array_unique(array_map(static fn(array $a): string => (string)$a['estado_evidencia'], $afVigentes)));
            return sprintf('Todas las afirmaciones vigentes (%d) están únicamente en «%s»; falta evidencia confirmada por el cliente.', count($afVigentes), $estados);
        }

        $estados = implode(', ', array_unique(array_map(static fn(array $a): string => (string)$a['estado_evidencia'], $afVigentes)));
        $vigencias = array_unique(array_map(static fn(array $a): string => (string)$a['vigencia'], $afVigentes));
        if (in_array('Confirmado por el cliente', array_column($afVigentes, 'estado_evidencia'), true) && !in_array('vigente con evidencia', $vigencias, true)) {
            return sprintf('Existe evidencia registrada (%s), pero su vigencia está pendiente; falta confirmación vigente con fecha reciente (≤ 90 días).', $estados);
        }
        return sprintf('Hay evidencia parcial (%s), pero ninguna afirmación «Confirmado por el cliente» o «Corroborado por fuentes independientes» con vigencia «vigente con evidencia».', $estados);
    }

    private static function construirTareaCorrectiva(array $celda, string $estado): string {
        $familia = (string)$celda['familia'];
        $nivel = (string)$celda['nivel'];

        $base = match ($familia) {
            'Compras de bienes' => sprintf(
                'Buscar en el portal oficial de proveedores de Las Bambas y publicaciones institucionales el cargo de nivel %s que evalúa homologaciones y compras de bienes FRP/PRFV.',
                $nivel
            ),
            'Materiales y almacenes' => sprintf(
                'Consultar reportes oficiales de sostenibilidad, operaciones o portal de proveedores para documentar el rol de nivel %s en materiales y almacenes.',
                $nivel
            ),
            default => sprintf(
                'Revisar el sitio oficial y memoria institucional de Las Bambas para documentar cargos vigentes de %s en nivel %s.',
                $familia,
                $nivel
            ),
        };

        $prefijo = match ($estado) {
            self::ESTADO_SIN_EVIDENCIA => 'Levantar evidencia primaria: ',
            self::ESTADO_SOLO_SUGERIDA => 'Verificar hipótesis o conflicto antes de planificar contacto: ',
            default => 'Confirmar con fuente oficial del cliente y fecha vigente: ',
        };

        $consultas = [];
        if (!empty($celda['consulta_es'])) {
            $consultas[] = 'ES: ' . $celda['consulta_es'];
        }
        if (!empty($celda['consulta_en'])) {
            $consultas[] = 'EN: ' . $celda['consulta_en'];
        }

        $texto = $prefijo . $base;
        if ($consultas) {
            $texto .= ' Consultas previstas del D0 → ' . implode(' | ', $consultas) . '.';
        }
        return $texto;
    }

    public static function claseEstado(string $estado): string {
        return match ($estado) {
            self::ESTADO_CON_EVIDENCIA_CLIENTE => 'cell-covered',
            self::ESTADO_EVIDENCIA_PARCIAL => 'cell-partial',
            self::ESTADO_SOLO_SUGERIDA => 'cell-suggested',
            self::ESTADO_SIN_EVIDENCIA => 'cell-empty',
            default => 'cell-na',
        };
    }
}
