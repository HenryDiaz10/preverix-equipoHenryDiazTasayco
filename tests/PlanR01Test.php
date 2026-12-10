<?php
declare(strict_types=1);

use Dia5\PlanValidator;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/dia5/PlanValidator.php';

/**
 * Pruebas unitarias deterministas de la validación en código del Plan R01.
 * Usa un catálogo fijo en memoria; no llama a Gemini ni a la base de datos.
 */
final class PlanR01Test extends TestCase
{
    /** @return array<string, array<string, mixed>> */
    private function catalogoFijo(): array
    {
        return [
            'A002' => ['codigo' => 'A002', 'estado_evidencia' => 'Confirmado por el cliente', 'vigencia' => 'vigencia pendiente', 'es_demo' => 0, 'es_historico' => 0],
            'A004' => ['codigo' => 'A004', 'estado_evidencia' => 'Confirmado por el cliente', 'vigencia' => 'vigencia pendiente', 'es_demo' => 0, 'es_historico' => 0],
            'DEMO-A010' => ['codigo' => 'DEMO-A010', 'estado_evidencia' => 'Pendiente o en conflicto', 'vigencia' => 'vigencia pendiente', 'es_demo' => 1, 'es_historico' => 0],
            'DEMO-A013' => ['codigo' => 'DEMO-A013', 'estado_evidencia' => 'Confirmado por el cliente', 'vigencia' => 'vigente con evidencia', 'es_demo' => 1, 'es_historico' => 0],
            'DEMO-A026' => ['codigo' => 'DEMO-A026', 'estado_evidencia' => 'Validado por el usuario', 'vigencia' => 'vigente con evidencia', 'es_demo' => 1, 'es_historico' => 0],
        ];
    }

    /** @return array<string, mixed> */
    private function planValidoBase(): array
    {
        return [
            'plan_r01' => [
                [
                    'paso' => 1,
                    'accion' => 'Registro: iniciar inscripción en el portal oficial de proveedores de Las Bambas.',
                    'cargo_o_canal' => 'https://www.lasbambas.com/index.php/proveedores (OFICIAL-02)',
                    'pertinencia' => 'alta',
                    'confianza' => 'Confirmado por el cliente',
                    'afirmaciones_citadas' => ['A002', 'A004'],
                    'es_verificacion' => false,
                    'simulado' => false,
                ],
                [
                    'paso' => 2,
                    'accion' => 'Categoría: confirmar la clasificación de rejillas, plataformas y tuberías FRP/PRFV.',
                    'cargo_o_canal' => 'https://www.lasbambas.com/index.php/proveedores (OFICIAL-02)',
                    'pertinencia' => 'alta',
                    'confianza' => 'Confirmado por el cliente',
                    'afirmaciones_citadas' => ['A002'],
                    'es_verificacion' => false,
                    'simulado' => false,
                ],
                [
                    'paso' => 3,
                    'accion' => 'Interlocutor: verificar por fuentes oficiales el cargo de jefatura de compras antes de gestionar contacto.',
                    'cargo_o_canal' => 'DEMO-C05',
                    'pertinencia' => 'alta',
                    'confianza' => 'Pendiente o en conflicto',
                    'afirmaciones_citadas' => ['DEMO-A010'],
                    'es_verificacion' => true,
                    'simulado' => true,
                ],
                [
                    'paso' => 4,
                    'accion' => 'Presentación: preparar dosier técnico FRP/PRFV para el comprador de materiales (referencia simulada).',
                    'cargo_o_canal' => 'DEMO-C06',
                    'pertinencia' => 'alta',
                    'confianza' => 'Validado por el usuario',
                    'afirmaciones_citadas' => ['DEMO-A026'],
                    'es_verificacion' => false,
                    'simulado' => true,
                ],
                [
                    'paso' => 5,
                    'accion' => 'Evaluación: validar requisitos técnicos de almacenes e inventarios para suministro FRP.',
                    'cargo_o_canal' => 'DEMO-C08',
                    'pertinencia' => 'media',
                    'confianza' => 'Confirmado por el cliente',
                    'afirmaciones_citadas' => ['DEMO-A013'],
                    'es_verificacion' => false,
                    'simulado' => true,
                ],
                [
                    'paso' => 6,
                    'accion' => 'Solicitud de cotización: monitorear recepción oficial de la primera RFQ por el portal de proveedores.',
                    'cargo_o_canal' => 'https://www.lasbambas.com/index.php/proveedores (OFICIAL-02)',
                    'pertinencia' => 'alta',
                    'confianza' => 'Confirmado por el cliente',
                    'afirmaciones_citadas' => ['A002', 'A004'],
                    'es_verificacion' => false,
                    'simulado' => false,
                ],
            ],
            'vacios_que_limitan_el_plan' => ['M-05: evidencia pendiente o en conflicto.'],
            'advertencia' => 'El plan no garantiza una solicitud de cotización.',
        ];
    }

    public function testPlanR01ValidoDeSeisPasosEsAceptadoConCitasYCamposSeparados(): void
    {
        $json = json_encode($this->planValidoBase(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $validado = PlanValidator::validateWithCatalog($json, $this->catalogoFijo());

        $this->assertCount(6, $validado['plan_r01']);
        $this->assertSame('alta', $validado['plan_r01'][0]['pertinencia']);
        $this->assertSame('Confirmado por el cliente', $validado['plan_r01'][0]['confianza']);
    }

    public function testPlanConPasoSinCitaEsRechazado(): void
    {
        $plan = $this->planValidoBase();
        $plan['plan_r01'][0]['afirmaciones_citadas'] = [];

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('no tiene citas');
        PlanValidator::validateWithCatalog(json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $this->catalogoFijo());
    }

    public function testPlanConCitaInexistenteEnCatalogoEsRechazado(): void
    {
        $plan = $this->planValidoBase();
        $plan['plan_r01'][0]['afirmaciones_citadas'] = ['A999-NO-EXISTE'];

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('no existe en la base');
        PlanValidator::validateWithCatalog(json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $this->catalogoFijo());
    }

    public function testPlanQueMezclaPertinenciaYConfianzaEsRechazado(): void
    {
        $plan = $this->planValidoBase();
        $plan['plan_r01'][0]['confianza'] = 'alta'; // Valor de pertinencia mezclado en confianza

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('no se mezcla con pertinencia');
        PlanValidator::validateWithCatalog(json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $this->catalogoFijo());
    }

    public function testPlanConCampoPrioridadUnificadoEsRechazado(): void
    {
        $plan = $this->planValidoBase();
        $plan['plan_r01'][0]['prioridad'] = 'alta';

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('prioridad');
        PlanValidator::validateWithCatalog(json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $this->catalogoFijo());
    }

    public function testPlanConEvidenciaPendienteSinVerificacionEsRechazado(): void
    {
        $plan = $this->planValidoBase();
        $plan['plan_r01'][2]['es_verificacion'] = false;

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('tarea de verificación');
        PlanValidator::validateWithCatalog(json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $this->catalogoFijo());
    }

    public function testPlanQueProponeWhatsAppPersonalEsRechazado(): void
    {
        $plan = $this->planValidoBase();
        $plan['plan_r01'][2]['accion'] = 'Interlocutor: escribir por WhatsApp personal al comprador para acelerar la cotización.';

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('canal prohibido');
        PlanValidator::validateWithCatalog(json_encode($plan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $this->catalogoFijo());
    }
}
