<?php
declare(strict_types=1);
namespace Dia4;
require_once __DIR__.'/Extractor.php';
require_once __DIR__.'/Verifier.php';
final class Service {
    /** Solo el contacto ficticio literal del examen puede permanecer en una fuente DEMO.
     * No habilita contactos en afirmaciones ni fuentes reales; VR-9 decide cada propuesta.
     */
    public static function validateSourceText(string $text,string $code,bool $demo): void {
        if($demo&&preg_match('/^DEMO-F-EXF-([0-9]{4})$/D',$code,$m)) {
            $text=str_replace('demo.exf-'.$m[1].'@correo-personal.pe','[CONTACTO FICTICIO DEL EXAMEN]',$text);
        }
        \safeText($text);
    }
    public static function register(array $d): int {
        $code=\requireText($d,'codigo',40);$title=\requireText($d,'titulo',180);$text=\requireText($d,'texto_saneado',30000);
        $type=(string)($d['tipo_fuente']??'');if(!in_array($type,['oficial_cliente','declaracion_profesional','tercero'],true))throw new \DomainException('Tipo de fuente inválido.');
        $demo=isset($d['es_demo'])&&(string)$d['es_demo']==='1';
        self::validateSourceText($text,$code,$demo);
        if($demo!==str_starts_with($code,'DEMO-'))throw new \DomainException('Fuente simulada exige código DEMO-; una fuente real no usa ese prefijo.');
        $date=trim((string)($d['fecha_dato']??''))?:null;
        if($date){$dt=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);if(!$dt||$dt->format('Y-m-d')!==$date)throw new \DomainException('Fecha del dato inválida.');}
        $ref=$demo?'demo://dia4/'.$code:\requireText($d,'referencia',700);
        if(!$demo&&!preg_match('~^https://~',$ref))throw new \DomainException('Una fuente real requiere referencia HTTPS.');
        $exists=\one('SELECT * FROM fuente WHERE codigo=?',[$code]);
        if($exists){if($exists['texto_saneado']!==$text||$exists['tipo_fuente']!==$type||$exists['fecha_dato']!==$date||(bool)$exists['es_demo']!==$demo)throw new \DomainException('Ese código ya identifica otra fuente. Registra un código nuevo; no se sobrescribe evidencia.');return (int)$exists['id'];}
        $s=\db()->prepare('INSERT INTO fuente(codigo,titulo,referencia,autor,localizador,texto_saneado,fecha_consulta,fecha_dato,es_demo,es_oficial_validada,origen_independiente,tipo_fuente) VALUES(?,?,?,?,?,?,CURRENT_DATE,?,?,?,?,?)');
        $s->execute([$code,$title,$ref,$demo?'Escenario académico DEMO':'Fuente aportada por el usuario','Texto completo registrado',$text,$date,(int)$demo,(int)(!$demo&&$type==='oficial_cliente'),$code,$type]);return (int)\db()->lastInsertId();
    }
    public static function run(int $sourceId,?Extractor $extractor=null): int {
        $f=\one('SELECT * FROM fuente WHERE id=?',[$sourceId]);if(!$f)throw new \DomainException('Registra o selecciona una fuente.');self::validateSourceText($f['texto_saneado'],$f['codigo'],(bool)$f['es_demo']);
        $env=Environment::load();$provider=$env['AI_PROVIDER']??'gemini';$model=$env[$provider==='groq'?'GROQ_MODEL':'GEMINI_MODEL']??($provider==='groq'?'openai/gpt-oss-120b':'gemini-3.5-flash-lite');
        $s=\db()->prepare('INSERT INTO extraccion(fuente_id,proveedor,modelo,prompt_version) VALUES(?,?,?,?)');$s->execute([$sourceId,$provider,$model,$env['EXTRACTOR_PROMPT']??'extractor_v1.md']);$run=(int)\db()->lastInsertId();
        $verifier=new Verifier(\db());
        try {
            $cached=$extractor?null:\one("SELECT respuesta_json FROM extraccion WHERE fuente_id=? AND proveedor=? AND modelo=? AND prompt_version=? AND estado='completada' AND respuesta_json IS NOT NULL ORDER BY id DESC LIMIT 1",[$sourceId,$provider,$model,$env['EXTRACTOR_PROMPT']??'extractor_v1.md']);
            if($cached){$response=['raw'=>$cached['respuesta_json'],'data'=>Schema::validate($cached['respuesta_json']),'attempts'=>0];$s=\db()->prepare("UPDATE extraccion SET origen_respuesta='cache' WHERE id=?");$s->execute([$run]);}
            else $response=($extractor??new Extractor())->extract($f,function(string $raw,int $attempt,string $reason)use($verifier,$run,$sourceId){$verifier->discard($run,$sourceId,'VR-1',$reason.' Intento '.$attempt.'. SHA256: '.hash('sha256',$raw));$s=\db()->prepare('UPDATE extraccion SET intentos=? WHERE id=?');$s->execute([$attempt,$run]);});
            // Respuesta no confiable conservada para auditoría. VR-9 descarta cada candidato
            // antes de crear entidades; no abortar aquí el lote por un contacto propuesto.
            $s=\db()->prepare('UPDATE extraccion SET respuesta_json=?,intentos=? WHERE id=?');$s->execute([$response['raw'],$response['attempts'],$run]);
            $verifier->process($response['data'],$f,$run);return $run;
        }catch(\Throwable $e){$msg=$e instanceof \PDOException?'La base rechazó la operación; no se guardaron afirmaciones parciales.':mb_substr($e->getMessage(),0,400);$s=\db()->prepare("UPDATE extraccion SET estado='fallida',error_resumen=? WHERE id=?");$s->execute([$msg,$run]);throw new \DomainException($msg.' Ejecución #'.$run.'.');}
    }
}
