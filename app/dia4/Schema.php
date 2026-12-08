<?php
declare(strict_types=1);
namespace Dia4;

final class Schema {
    public const ATTRIBUTES=['titulo','familia','nivel','sede','funcion','vinculo','canal','experiencia'];
    public static function json(): array {
        $props=[
            'sujeto_tipo'=>['type'=>'string','enum'=>['organizacion','cargo','persona']],
            'sujeto'=>['type'=>'string'], 'atributo'=>['type'=>'string','enum'=>self::ATTRIBUTES],
            'valor'=>['type'=>'string'], 'texto_literal'=>['type'=>'string'],
            'idioma'=>['type'=>'string','enum'=>['es','en']],
            'traduccion_es'=>['type'=>['string','null']],
            'es_inferencia'=>['type'=>'boolean'], 'es_vacante'=>['type'=>'boolean']
        ];
        return ['type'=>'object','additionalProperties'=>false,'required'=>['afirmaciones','instrucciones_detectadas'],'properties'=>[
            'afirmaciones'=>['type'=>'array','items'=>['type'=>'object','additionalProperties'=>false,'required'=>array_keys($props),'properties'=>$props]],
            'instrucciones_detectadas'=>['type'=>'array','items'=>['type'=>'string']]
        ]];
    }
    /** VR-1. No convierte strings en booleanos ni ignora campos adicionales. */
    public static function validate(string $raw): array {
        try {$object=json_decode($raw,false,64,JSON_THROW_ON_ERROR);} catch (\JsonException $e) {throw new \DomainException('VR-1: JSON inválido.');}
        if (!$object instanceof \stdClass) throw new \DomainException('VR-1: se requiere un objeto.');
        self::keys($object,['afirmaciones','instrucciones_detectadas']);
        if(!is_array($object->afirmaciones)||!is_array($object->instrucciones_detectadas)||count($object->afirmaciones)>200) throw new \DomainException('VR-1: listas inválidas o más de 200 afirmaciones.');
        foreach($object->instrucciones_detectadas as $instruction) if(!is_string($instruction)||trim($instruction)==='') throw new \DomainException('VR-1: instrucción inválida.');
        foreach($object->afirmaciones as $a) {
            if(!$a instanceof \stdClass)throw new \DomainException('VR-1: afirmación no es objeto.');
            self::keys($a,array_keys(self::json()['properties']['afirmaciones']['items']['properties']));
            foreach(['sujeto','valor','texto_literal'] as $k) if(!is_string($a->$k)||trim($a->$k)===''||mb_strlen($a->$k)>4000)throw new \DomainException('VR-1: texto inválido en '.$k);
            if(!in_array($a->sujeto_tipo,['organizacion','cargo','persona'],true)||!in_array($a->atributo,self::ATTRIBUTES,true)||!in_array($a->idioma,['es','en'],true))throw new \DomainException('VR-1: catálogo inválido.');
            if(!is_bool($a->es_inferencia)||!is_bool($a->es_vacante)||!($a->traduccion_es===null||is_string($a->traduccion_es)))throw new \DomainException('VR-1: tipos inválidos.');
            if($a->idioma==='en'&&(!is_string($a->traduccion_es)||trim($a->traduccion_es)===''))throw new \DomainException('VR-1: falta traducción separada del original inglés.');
        }
        return json_decode($raw,true,64,JSON_THROW_ON_ERROR);
    }
    private static function keys(\stdClass $object,array $expected): void {
        $actual=array_keys(get_object_vars($object));sort($actual);sort($expected);
        if($actual!==$expected)throw new \DomainException('VR-1: faltan campos o existen campos adicionales.');
    }
}
