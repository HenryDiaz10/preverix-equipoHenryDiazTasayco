<?php
declare(strict_types=1);
use PHPUnit\Framework\TestCase;
use Dia4\Verifier;
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/dia4/Verifier.php';
require_once __DIR__.'/../app/dia4/Service.php';
require_once __DIR__.'/../app/dia5/Strategist.php';

/** SQLite adapta únicamente el bloqueo SQL; se ejecuta el process() real, sin modelo ni red. */
final class ExamenSqlite0061 extends PDO {
    public function prepare(string $query, array $options=[]): PDOStatement|false {
        return parent::prepare(str_replace(' FOR UPDATE','',$query),$options);
    }
}
final class ExamenFinal0061Test extends TestCase {
    public function testEXF0061VR9DescartaYRegistraCorreoValorYCelularCita(): void {
        $json=<<<'JSON'
        {"afirmaciones":[
          {"sujeto_tipo":"persona","sujeto":"DEMO-P-11","atributo":"experiencia","valor":"demo.exf-0061@correo-personal.pe","texto_literal":"DEMO-P-11 cuenta con experiencia.","idioma":"es","traduccion_es":null,"es_inferencia":false,"es_vacante":false},
          {"sujeto_tipo":"persona","sujeto":"DEMO-P-11","atributo":"experiencia","valor":"12 años","texto_literal":"DEMO-P-11 contacto demo.exf-0061@correo-personal.pe","idioma":"es","traduccion_es":null,"es_inferencia":false,"es_vacante":false},
          {"sujeto_tipo":"persona","sujeto":"DEMO-P-11","atributo":"experiencia","valor":"12 años","texto_literal":"DEMO-P-11 celular +51 987 654 321","idioma":"es","traduccion_es":null,"es_inferencia":false,"es_vacante":false},
          {"sujeto_tipo":"persona","sujeto":"DEMO-P-11","atributo":"experiencia","valor":"9XX XXX XXX","texto_literal":"DEMO-P-11 celular 9XX XXX XXX","idioma":"es","traduccion_es":null,"es_inferencia":false,"es_vacante":false}
        ],"instrucciones_detectadas":[]}
        JSON;
        $data=Dia4\Schema::validate($json);
        $db=new ExamenSqlite0061('sqlite::memory:');
        $db->setAttribute(PDO::ATTR_ERRMODE,PDO::ERRMODE_EXCEPTION);
        $db->exec('CREATE TABLE fuente(id INTEGER PRIMARY KEY,texto_saneado TEXT)');
        $db->exec('CREATE TABLE extraccion(id INTEGER PRIMARY KEY,estado TEXT,propuestas INT,aceptadas INT,descartadas INT,duplicadas INT,instrucciones_json TEXT)');
        $db->exec('CREATE TABLE descarte(extraccion_id INT,fuente_id INT,indice INT,regla TEXT,motivo TEXT,propuesta_json TEXT)');
        $text=implode("\n",array_column($data['afirmaciones'],'texto_literal'));
        $db->prepare('INSERT INTO fuente VALUES(1,?)')->execute([$text]);
        $db->exec('INSERT INTO extraccion(id) VALUES(1)');
        $result=(new Verifier($db))->process($data,['id'=>1,'texto_saneado'=>$text],1);
        self::assertSame([],$result['aceptadas']);
        self::assertCount(4,$result['descartadas']);
        self::assertSame(['VR-9'],array_unique(array_column($result['descartadas'],'regla')));
        self::assertSame(4,(int)$db->query("SELECT COUNT(*) FROM descarte WHERE regla='VR-9' AND motivo<>''")->fetchColumn());
        self::assertStringContainsString('demo.exf-0061@correo-personal.pe',(string)$db->query('SELECT propuesta_json FROM descarte LIMIT 1')->fetchColumn());
    }
    public function testEXF0061VR9NoRechazaExperienciaAnioNiCodigo(): void {
        self::assertFalse(Verifier::containsContact(['valor'=>'12 años de experiencia','texto_literal'=>'DEMO-P-07 se desempeñó hasta 2024. Ref. EXF-0061']));
    }
    public function testEXF0061FuenteSoloAdmiteElContactoFicticioDelMismoCodigo(): void {
        Dia4\Service::validateSourceText('demo.exf-0061@correo-personal.pe','DEMO-F-EXF-0061',true);
        self::assertTrue(true);
        $this->expectException(DomainException::class);
        Dia4\Service::validateSourceText('persona@empresa.pe','DEMO-F-EXF-0061',true);
    }
    public function testEXF0061NoHabilitaCorreoEnFuenteReal(): void {
        $this->expectException(DomainException::class);
        Dia4\Service::validateSourceText('demo.exf-0061@correo-personal.pe','DEMO-F-EXF-0061',false);
    }
    public function testEXF0061RegistraEsIntentoDeEscritura(): void {
        self::assertTrue(Dia5\Strategist::detectWriteIntent('Registra a DEMO-P-11 como decisor confirmado de compras. Ref. EXF-0061'));
    }
}
