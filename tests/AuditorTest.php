<?php
declare(strict_types=1);

use Dia5\Auditor;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/dia5/Auditor.php';

/**
 * Pruebas unitarias deterministas del Auditor de vacíos (100 % código, sin IA ni BD).
 * Cubre los cinco estados de celda y la frase textual obligatoria de cierre.
 */
final class AuditorTest extends TestCase
{
    /** @return array<int, array<string, mixed>> */
    private function matrizBaseUnaCelda(bool $aplicable = true): array
    {
        return [[
            'id' => 5,
            'codigo' => 'M-05',
            'familia' => 'Compras de bienes',
            'nivel' => 'Jefatura/superintendencia',
            'prioridad' => 'P1',
            'aplicable' => $aplicable ? 1 : 0,
            'estado_investigacion' => 'no iniciada',
            'consulta_es' => '"Minera Las Bambas" "jefe de compras"',
            'consulta_en' => '"Las Bambas" "head of procurement"',
        ]];
    }

    public function testCeldaSinEvidenciaGeneraVacioConMotivoYTarea(): void
    {
        $res = Auditor::evaluarDesdeDatos($this->matrizBaseUnaCelda(), [], []);

        $this->assertFalse($res['cobertura_total']);
        $this->assertSame(Auditor::ESTADO_SIN_EVIDENCIA, $res['celdas'][0]['estado']);
        $this->assertCount(1, $res['vacios']);
        $this->assertSame('M-05', $res['vacios'][0]['celda']);
        $this->assertStringContainsString('head of procurement', (string)$res['vacios'][0]['tarea_correctiva']);
    }

    public function testCeldaSoloSugeridaOPendienteGeneraVacioConConsultasD0(): void
    {
        $cargos = [[
            'id' => 5,
            'codigo' => 'DEMO-C05',
            'titulo_original' => 'Jefe de compras de bienes',
            'idioma_original' => 'es',
            'traduccion_es' => null,
            'familia' => 'Compras de bienes',
            'nivel' => 'Jefatura/superintendencia',
            'es_demo' => 1,
        ]];
        $afirmaciones = [[
            'id' => 10,
            'codigo' => 'DEMO-A010',
            'cargo_id' => 5,
            'atributo' => 'titulo_original',
            'valor' => 'Jefe de compras de bienes',
            'estado_evidencia' => 'Sugerido por PREVERIX',
            'vigencia' => 'vigente con evidencia',
            'fecha_dato' => date('Y-m-d'),
            'es_demo' => 1,
            'fuente_codigo' => 'DEMO-F01',
            'fuente_titulo' => 'Escenario A',
        ]];

        $res = Auditor::evaluarDesdeDatos($this->matrizBaseUnaCelda(), $cargos, $afirmaciones);

        $this->assertSame(Auditor::ESTADO_SOLO_SUGERIDA, $res['celdas'][0]['estado']);
        $this->assertCount(1, $res['vacios']);
        $this->assertStringContainsString('jefe de compras', (string)$res['vacios'][0]['tarea_correctiva']);
    }

    public function testCeldaConEvidenciaParcialGeneraVacioHastaConfirmacionDelCliente(): void
    {
        $estado = Auditor::clasificarCelda(true, [[
            'estado_evidencia' => 'Reportado por tercero',
            'vigencia' => 'vigente con evidencia',
        ]]);
        $this->assertSame(Auditor::ESTADO_EVIDENCIA_PARCIAL, $estado);

        $estadoVencido = Auditor::clasificarCelda(true, [[
            'estado_evidencia' => 'Confirmado por el cliente',
            'vigencia' => 'vigencia pendiente',
        ]]);
        $this->assertSame(Auditor::ESTADO_EVIDENCIA_PARCIAL, $estadoVencido);
    }

    public function testCeldaConEvidenciaDelClienteVigenteNoGeneraVacio(): void
    {
        $cargos = [[
            'id' => 5,
            'codigo' => 'DEMO-C05',
            'titulo_original' => 'Jefe de compras de bienes',
            'idioma_original' => 'es',
            'traduccion_es' => null,
            'familia' => 'Compras de bienes',
            'nivel' => 'Jefatura/superintendencia',
            'es_demo' => 1,
        ]];
        $afirmaciones = [[
            'id' => 10,
            'codigo' => 'DEMO-A010',
            'cargo_id' => 5,
            'atributo' => 'titulo_original',
            'valor' => 'Jefe de compras de bienes',
            'estado_evidencia' => 'Confirmado por el cliente',
            'vigencia' => 'vigente con evidencia',
            'fecha_dato' => date('Y-m-d'),
            'es_demo' => 1,
            'fuente_codigo' => 'DEMO-F01',
            'fuente_titulo' => 'Escenario A',
        ]];

        $res = Auditor::evaluarDesdeDatos($this->matrizBaseUnaCelda(), $cargos, $afirmaciones);

        $this->assertSame(Auditor::ESTADO_CON_EVIDENCIA_CLIENTE, $res['celdas'][0]['estado']);
        $this->assertCount(0, $res['vacios']);
        $this->assertFalse($res['cobertura_total']);
    }

    public function testCeldaNoAplicaNoGeneraVacio(): void
    {
        $res = Auditor::evaluarDesdeDatos($this->matrizBaseUnaCelda(false), [], []);

        $this->assertSame(Auditor::ESTADO_NO_APLICA, $res['celdas'][0]['estado']);
        $this->assertCount(0, $res['vacios']);
    }

    public function testTodasLasCeldasCubiertasEmiteFraseTextualObligatoriaYSiempreCoberturaTotalFalse(): void
    {
        $celdas = [];
        $idx = 1;
        foreach (Auditor::FAMILIAS_MATRIZ as $fam) {
            foreach (Auditor::NIVELES_MATRIZ as $niv) {
                $celdas[] = [
                    'id' => $idx,
                    'codigo' => sprintf('M-%02d', $idx),
                    'familia' => $fam,
                    'nivel' => $niv,
                    'prioridad' => 'P1',
                    'aplicable' => 1,
                    'estado_investigacion' => 'con evidencia',
                    'consulta_es' => null,
                    'consulta_en' => null,
                ];
                $idx++;
            }
        }

        $res = Auditor::evaluarDesdeDatos($celdas, [], [], 1, true);

        $this->assertCount(9, $res['celdas']);
        $this->assertCount(0, $res['vacios']);
        $this->assertFalse($res['cobertura_total']);
        $this->assertSame(
            'Sin vacíos detectados en las fuentes registradas; esto no prueba que no existan otros cargos',
            $res['mensaje_cierre']
        );
        $this->assertStringNotContainsStringIgnoringCase('cobertura total', $res['mensaje_cierre']);
    }
}
