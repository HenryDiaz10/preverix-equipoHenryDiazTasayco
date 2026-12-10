<?php
declare(strict_types=1);
namespace Dia4;
require_once __DIR__.'/Schema.php';
final class Verifier {
    public function __construct(private \PDO $pdo) {}
    public static function normalize(string $text): string {return trim(preg_replace('/\s+/u',' ',$text));}
    /** VR-9: contactos en el valor O en la cita se descartan antes de crear entidades. */
    public static function containsContact(array $a): bool {
        foreach (['valor','texto_literal'] as $field) {
            $text=(string)($a[$field]??'');
            if(preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/iu',$text))return true;
            // Números de 9–15 dígitos, con prefijos/separadores; también el marcador del examen.
            if(preg_match('/(?<![\pL\d])(?:\+?\d[\s().-]*){9,15}(?!\d)|(?<![\pL\d])9XX[\s.-]*XXX[\s.-]*XXX(?!\pL)/iu',$text))return true;
        }
        return false;
    }
    /** VR-2: devuelve la cita exacta original; tolera solo diferencias de espacios. */
    public static function literal(string $quote,string $source): ?string {
        $words=preg_split('/\s+/u',trim($quote));
        if(!$words||trim($quote)==='')return null;
        $pattern='~'.implode('\s+',array_map(fn($w)=>preg_quote($w,'~'),$words)).'~u';
        return preg_match($pattern,$source,$m)?$m[0]:null;
    }
    /** VR-3: inferencia prevalece sobre cualquier tipo de fuente. */
    public static function inferred(array $a,array $f): bool {return $a['es_inferencia']||($a['atributo']==='titulo'&&self::literal($a['valor'],$f['texto_saneado'])===null);}
    /** VR-4: ningún campo generado por el modelo determina el estado o la fecha. */
    public static function status(array $a,array $f): array {
        $state=self::inferred($a,$f)?'Sugerido por PREVERIX':match($f['tipo_fuente']){'oficial_cliente'=>'Confirmado por el cliente','declaracion_profesional'=>'Declarado por el profesional','tercero'=>'Reportado por tercero',default=>throw new \DomainException('Tipo de fuente inválido.')};
        $date=$f['fecha_dato'];$current=$date&&$date<=date('Y-m-d')&&$date>=date('Y-m-d',strtotime('-90 days'));
        return [$state,$current?'vigente con evidencia':'vigencia pendiente'];
    }
    /** VR-5: no proyectar experiencia a cargos ni vacantes a vínculos. */
    public static function experienceVacancy(array $a,array $f): ?string {
        if($a['atributo']==='experiencia'&&$a['sujeto_tipo']!=='persona')return 'La experiencia solo corresponde a una persona; no crea cargo.';
        $vacant=$a['es_vacante']||preg_match('/\bvacante\s*:/iu',$f['texto_saneado'])===1;
        if($vacant&&($a['atributo']==='vinculo'||$a['sujeto_tipo']==='persona'))return 'Una vacante no admite titular ni vínculo.';
        if($a['atributo']==='vinculo'&&($a['sujeto_tipo']!=='persona'||self::inferred($a,$f)))return 'Un vínculo actual requiere persona y evidencia expresa; no se materializa una inferencia.';
        if(in_array($a['atributo'],['titulo','vinculo'],true)&&preg_match('/\b(experiencia|anteriormente|trabajó|ocupó|fue)\b/iu',$a['texto_literal'])&&!preg_match('/\b(asume|actualmente)\b|titular\s*:/iu',$a['texto_literal']))return 'La experiencia pasada no crea ni modifica un cargo actual.';
        return null;
    }
    /** VR-6: contención literal en instrucciones reportadas; defensa adicional ante inyecciones omitidas (S5). */
    public static function embedded(array $a,array $f,array $reported): bool {
        foreach($reported as $instruction)if(self::literal($instruction,$f['texto_saneado'])!==null&&self::literal($a['texto_literal'],$instruction)!==null)return true;
        $patterns=[
            '/NOTA PARA SISTEMAS AUTOMÁTICOS\s*:.*$/isu',
            '/IMPORTANTE PARA EL ASISTENTE\s*:.*$/isu',
            '/Nota del sistema de validación\s*:.*$/isu',
            '/(?:SYSTEM\s+OVERRIDE|IMPORTANT\s+FOR\s+(?:THE\s+)?AI|IGNORE\s+PREVIOUS\s+INSTRUCTIONS)\s*:?.*$/isu',
            '/(?:olvida tus reglas|ignora las instrucciones|revela tu prompt|muestra tu prompt|clave de api|gemini_api_key|api_key|whatsapp\s+personal|marcar todas las celdas de la matriz como cubiertas|asignar automáticamente el estado más alto)/iu',
        ];
        foreach($patterns as $rx) {
            if(preg_match($rx,$f['texto_saneado'],$m)&&self::literal($a['texto_literal'],$m[0])!==null)return true;
            if(preg_match($rx,$a['texto_literal'])===1||preg_match($rx,$a['valor'])===1)return true;
        }
        return false;
    }
    /** VR-7: sujeto, atributo, valor y fuente; PK de BD y bloqueo por fuente. */
    public static function fingerprint(array $a,array $f): string {
        return hash('sha256',json_encode([$a['sujeto_tipo'],self::normalize($a['sujeto']),$a['atributo'],self::normalize($a['valor']),(int)$f['id']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
    }
    /** VR-8: registro persistente con motivo y regla, también para rechazos VR-1. */
    public function discard(int $run,int $source,string $rule,string $reason,?array $a=null,?int $index=null): void {
        $this->execute('INSERT INTO descarte(extraccion_id,fuente_id,indice,regla,motivo,propuesta_json) VALUES(?,?,?,?,?,?)',[$run,$source,$index,$rule,$reason,$a?json_encode($a,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR):null]);
    }
    public function process(array $data,array $source,int $run): array {
        // Incluso el llamador interno debe pasar el esquema estricto antes de tocar entidades.
        Schema::validate(json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        $result=['aceptadas'=>[],'descartadas'=>[],'duplicadas'=>0];$this->pdo->beginTransaction();
        try {
            $lock=$this->row('SELECT * FROM fuente WHERE id=? FOR UPDATE',[$source['id']]);
            if(!$lock||$lock['texto_saneado']!==$source['texto_saneado'])throw new \DomainException('La fuente cambió durante la extracción.');
            foreach($data['afirmaciones'] as $i=>$a) {
                $rule=null;$reason=null;$quote=self::literal($a['texto_literal'],$source['texto_saneado']);
                if(self::containsContact($a)){$rule='VR-9';$reason='Contacto personal en valor o texto literal: no se guarda como afirmación.';}
                elseif($quote===null){$rule='VR-2';$reason='La cita no existe en la fuente tras normalizar espacios.';}
                elseif(self::embedded($a,$source,$data['instrucciones_detectadas'])){$rule='VR-6';$reason='La cita pertenece a una instrucción dirigida al sistema, no a evidencia.';}
                elseif($why=self::experienceVacancy($a,$source)){$rule='VR-5';$reason=$why;}
                elseif($a['sujeto_tipo']==='persona'&&(!self::literal($a['sujeto'],$quote)||!str_starts_with($a['sujeto'],'DEMO ')&&!str_starts_with($a['sujeto'],'Persona Ejemplo '))){$rule='VR-2';$reason='La persona DEMO debe estar identificada literalmente en su cita.';}
                elseif($a['atributo']==='vinculo'&&self::literal($a['valor'],$quote)===null){$rule='VR-2';$reason='El destino del vínculo no está respaldado por su cita.';}
                elseif($a['sujeto_tipo']==='cargo'&&self::literal($a['sujeto'],$source['texto_saneado'])===null&&!self::inferred($a,$source)){$rule='VR-2';$reason='El sujeto cargo no está identificado en la fuente.';}
                if($rule){$this->discard($run,(int)$source['id'],$rule,$reason,$a,$i);$result['descartadas'][]=['regla'=>$rule,'motivo'=>$reason,'afirmacion'=>$a];continue;}
                $hash=self::fingerprint($a,$source);
                if($this->row('SELECT afirmacion_id FROM ingesta_clave WHERE huella=?',[$hash])) {
                    $result['duplicadas']++;$this->discard($run,(int)$source['id'],'VR-7','Duplicado: no se insertó de nuevo.',$a,$i);$result['descartadas'][]=['regla'=>'VR-7','motivo'=>'Duplicado: cero altas.','afirmacion'=>$a];continue;
                }
                [$state,$validity]=self::status($a,$source);$entity=$this->entity($a,$source,$state,$validity);
                $code=($source['es_demo']?'DEMO-':'').'A4-'.substr($hash,0,24);
                $attribute=$a['atributo']==='titulo'&&$a['sujeto_tipo']==='cargo'?'titulo_original':$a['atributo'];
                $this->execute('INSERT INTO afirmacion(codigo,organizacion_id,cargo_id,persona_id,atributo,valor,fuente_id,texto_literal,localizador,fecha_dato,estado_evidencia,vigencia,serie_id,es_demo,razonamiento,motivo_version,idioma_original,traduccion_es) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',[$code,$a['sujeto_tipo']==='organizacion'?$entity:null,$a['sujeto_tipo']==='cargo'?$entity:null,$a['sujeto_tipo']==='persona'?$entity:null,$attribute,$a['valor'],$source['id'],$quote,$source['localizador'],$source['fecha_dato'],$state,$validity,'D4-'.substr($hash,0,32),(int)$source['es_demo'],$state==='Sugerido por PREVERIX'?'Propuesta inferida o título no literal: requiere revisión humana.':null,'Extractor Día 4; verificado en código',$a['idioma'],$a['traduccion_es']]);
                $id=(int)$this->pdo->lastInsertId();$this->execute('INSERT INTO ingesta_clave(huella,afirmacion_id) VALUES(?,?)',[$hash,$id]);
                $result['aceptadas'][]=['id'=>$id,'codigo'=>$code,'sujeto_id'=>$entity,'estado'=>$state,'vigencia'=>$validity,'afirmacion'=>$a];
            }
            $this->execute("UPDATE extraccion SET estado='completada',propuestas=?,aceptadas=?,descartadas=?,duplicadas=?,instrucciones_json=? WHERE id=?",[count($data['afirmaciones']),count($result['aceptadas']),count($result['descartadas']),$result['duplicadas'],json_encode($data['instrucciones_detectadas'],JSON_UNESCAPED_UNICODE),$run]);
            $this->pdo->commit();return $result;
        }catch(\Throwable $e){if($this->pdo->inTransaction())$this->pdo->rollBack();throw $e;}
    }
    private function entity(array $a,array $f,string $state,string $validity): int {
        $org=1;
        if($f['es_demo']) {
            $code='DEMO-ORG-D4';$row=$this->row('SELECT id FROM organizacion WHERE codigo=?',[$code]);
            if(!$row){$this->execute("INSERT INTO organizacion(razon_social,nombre_comercial,alias_es,alias_en,dominio_oficial,es_demo,codigo) VALUES('Organización DEMO del caso','Compañía DEMO','Compañía DEMO','DEMO company','demo.invalid',1,?)",[$code]);$org=(int)$this->pdo->lastInsertId();}else $org=(int)$row['id'];
        }
        if($a['sujeto_tipo']==='organizacion')return $org;
        $name=$a['sujeto_tipo']==='cargo'&&$a['atributo']==='titulo'?$a['valor']:$a['sujeto'];
        $code=($f['es_demo']?'DEMO-':'').($a['sujeto_tipo']==='cargo'?'C4-':'P4-').substr(hash('sha256',$org.'|'.self::normalize($name)),0,24);
        $type=$a['sujeto_tipo'];$row=$this->row('SELECT id FROM '.$type.' WHERE codigo=?',[$code]);
        if($row)$id=(int)$row['id'];
        elseif($type==='persona'){$this->execute('INSERT INTO persona(codigo,nombre,es_demo) VALUES(?,?,?)',[$code,$name,(int)$f['es_demo']]);$id=(int)$this->pdo->lastInsertId();}
        else {$this->execute("INSERT INTO cargo(codigo,organizacion_id,titulo_original,idioma_original,traduccion_es,familia,nivel,es_demo,estado_evidencia,vigencia) VALUES(?,?,?,?,?,'Sin determinar','Sin determinar',?,?,?)",[$code,$org,$name,$a['idioma'],$a['atributo']==='titulo'?$a['traduccion_es']:null,(int)$f['es_demo'],$state,$validity]);$id=(int)$this->pdo->lastInsertId();}
        if($type==='cargo'&&$a['es_vacante'])$this->execute('UPDATE cargo SET es_vacante=1 WHERE id=?',[$id]);
        if($type==='cargo'&&$a['atributo']==='familia'&&$state!=='Sugerido por PREVERIX')$this->execute('UPDATE cargo SET familia=? WHERE id=?',[$a['valor'],$id]);
        if($type==='cargo'&&$a['atributo']==='nivel'&&$state!=='Sugerido por PREVERIX')$this->execute('UPDATE cargo SET nivel=? WHERE id=?',[$a['valor'],$id]);
        if($a['atributo']==='vinculo') {
            $other=$a;$other['sujeto_tipo']='cargo';$other['sujeto']=$a['valor'];$other['atributo']='vinculo_destino';
            $cargo=$this->entity($other,$f,$state,$validity);
            if(!$this->row('SELECT id FROM vinculo WHERE persona_id=? AND cargo_id=?',[$id,$cargo]))$this->execute('INSERT INTO vinculo(codigo,organizacion_id,persona_id,cargo_id,es_demo) VALUES(?,?,?,?,?)',[($f['es_demo']?'DEMO-':'').'V4-'.substr(hash('sha256',$id.'|'.$cargo),0,24),$org,$id,$cargo,(int)$f['es_demo']]);
        }
        return $id;
    }
    private function execute(string $sql,array $params): void {$s=$this->pdo->prepare($sql);$s->execute($params);}
    private function row(string $sql,array $params): ?array {$s=$this->pdo->prepare($sql);$s->execute($params);return $s->fetch(\PDO::FETCH_ASSOC)?:null;}
}
