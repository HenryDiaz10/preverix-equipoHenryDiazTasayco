<?php
declare(strict_types=1);
date_default_timezone_set('America/Lima');
if (PHP_SAPI !== 'cli') { ini_set('display_errors', '0'); ini_set('log_errors', '1'); }
const EVIDENCIAS = ['Confirmado por el cliente','Declarado por el profesional','Corroborado por fuentes independientes','Reportado por tercero','Sugerido por PREVERIX','Pendiente o en conflicto','Validado por el usuario'];
const VIGENCIAS = ['vigente con evidencia','vigencia pendiente','histórico'];
const FAMILIAS = ['Dirección de la cadena de suministro','Compras de bienes','Materiales y almacenes','Contratos','Sin determinar'];
const NIVELES = ['Gerencia','Jefatura/superintendencia','Profesional','Sin determinar'];
function db(): PDO {
    static $pdo;
    if ($pdo) return $pdo;
    $path = __DIR__.'/config.local.php';
    if (!is_file($path)) throw new RuntimeException('Falta app/config.local.php. Sigue los pasos del README.');
    $c = require $path;
    if (PHP_SAPI==='cli' && defined('PREVERIX_TEST_DATABASE')) $c['database']=PREVERIX_TEST_DATABASE;
    $pdo = new PDO('mysql:host='.$c['host'].';port='.$c['port'].';dbname='.$c['database'].';charset=utf8mb4', $c['username'], $c['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false]);
    $pdo->exec("SET SESSION sql_mode='STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION'");
    $pdo->exec("SET time_zone='-05:00'");
    return $pdo;
}
function query(string $sql, array $args=[]): array {
    $s=db()->prepare($sql); $s->execute($args); return $s->fetchAll();
}
function one(string $sql,array $args=[]): ?array { return query($sql,$args)[0]??null; }
function h(mixed $v): string { return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
function requireText(array $data,string $key,int $max=2000): string {
    $v=trim((string)($data[$key]??''));
    if ($v==='' || mb_strlen($v)>$max) throw new DomainException('Completa '.$key.' (máximo '.$max.' caracteres).');
    return $v;
}
function safeText(string $text): void {
    if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}|(?:\+?\d[\s().-]*){9,}/iu',$text)) throw new DomainException('No se permiten datos de contacto en el texto. Retíralos antes de guardar.');
}
function guardarAfirmacion(array $d): int {
    $pdo=db();
    $source=(int)($d['fuente_id']??0);
    if (!$source) throw new DomainException('Selecciona una fuente: no se guarda ninguna afirmación sin evidencia.');
    $f=one('SELECT * FROM fuente WHERE id=?',[$source]);
    if (!$f) throw new DomainException('La fuente seleccionada no existe.');
    $valor=requireText($d,'valor'); $cita=requireText($d,'texto_literal');
    $localizador=requireText($d,'localizador',200); $motivo=requireText($d,'motivo_version',300);
    $estado=(string)($d['estado_evidencia']??''); $vig=(string)($d['vigencia']??'');
    if (!in_array($estado,EVIDENCIAS,true)||!in_array($vig,VIGENCIAS,true)) throw new DomainException('Estado o vigencia no válido.');
    $razon=trim((string)($d['razonamiento']??''));
    if (in_array($estado,['Sugerido por PREVERIX','Validado por el usuario'],true)&&$razon==='') throw new DomainException('Explica la inferencia o validación en el razonamiento.');
    foreach ([$valor,$cita,$localizador,$motivo,$razon] as $txt) safeText($txt);
    if (!str_contains($f['texto_saneado'],$cita)) throw new DomainException('La cita debe aparecer literalmente en el fragmento de la fuente.');
    $fecha=trim((string)($d['fecha_dato']??''))?:null;
    if ($fecha) { $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$fecha); if (!$dt||$dt->format('Y-m-d')!==$fecha) throw new DomainException('Fecha del dato inválida.'); }
    if ($vig==='vigente con evidencia' && (!$fecha||$fecha>date('Y-m-d')||$fecha<date('Y-m-d',strtotime('-90 days')))) throw new DomainException('Para esta fecha corresponde vigencia pendiente: falta fecha, es futura o supera 90 días.');
    $sec=(int)($d['fuente_secundaria_id']??0)?:null;
    if ($estado==='Corroborado por fuentes independientes') {
        $f2=$sec?one('SELECT * FROM fuente WHERE id=?',[$sec]):null;
        if (!$f2||$f2['origen_independiente']===$f['origen_independiente']||$razon==='') throw new DomainException('La corroboración exige segundo respaldo independiente y explicación.');
        if (!str_contains($f2['texto_saneado'],$cita)) throw new DomainException('La cita debe estar también en la segunda fuente para esta corroboración.');
    }
    $pdo->beginTransaction();
    try {
        $old=null; $id=(int)($d['corregir_id']??0);
        if ($id) {
            $old=one('SELECT * FROM afirmacion WHERE id=? FOR UPDATE',[$id]);
            if (!$old || $old['es_historico'] || (int)$old['version']!==(int)($d['version_esperada']??0)) throw new DomainException('Conflicto de versión: otra corrección ya cambió este dato. Recarga el detalle.');
        }
        $tipo=$old?($old['cargo_id']?'cargo':($old['persona_id']?'persona':'organizacion')):(string)($d['tipo']??'');
        if (!in_array($tipo,['cargo','persona','organizacion'],true)) throw new DomainException('Sujeto inválido.');
        $sujeto=$old?(int)$old[$tipo.'_id']:(int)($d['sujeto_id']??0);
        // Identificador SQL elegido exclusivamente de la lista cerrada anterior.
        $entity=one('SELECT * FROM '.$tipo.' WHERE id=?',[$sujeto]);
        if (!$entity) throw new DomainException('El sujeto no existe.');
        $demo=$tipo==='organizacion'?0:(int)$entity['es_demo'];
        if ($demo!==(int)$f['es_demo']) throw new DomainException('Un registro simulado necesita una fuente simulada; no atribuyas datos inventados a una fuente real.');
        $atributo=$old?$old['atributo']:(string)($d['atributo']??'');
        $permitidos=['organizacion'=>['razon_social','nombre_comercial','dominio_oficial','alias_es','alias_en','observacion'],'cargo'=>['titulo_original','especialidad','observacion'],'persona'=>['nombre','observacion']];
        if (!in_array($atributo,$permitidos[$tipo],true)) throw new DomainException('Atributo no permitido para el sujeto.');
        if ($tipo==='persona' && $atributo==='nombre' && !str_starts_with($valor,'Persona Ejemplo ')) throw new DomainException('Usa nombres manifiestamente ficticios: Persona Ejemplo …');
        $serie=$old?$old['serie_id']:'S-'.bin2hex(random_bytes(12));
        $version=$old?(int)$old['version']+1:1;
        if ($old) { $s=$pdo->prepare('UPDATE afirmacion SET es_historico=1 WHERE id=? AND es_historico=0');$s->execute([$id]); }
        $sql='INSERT INTO afirmacion (codigo,organizacion_id,cargo_id,persona_id,atributo,valor,fuente_id,fuente_secundaria_id,texto_literal,localizador,fecha_dato,estado_evidencia,vigencia,serie_id,version,anterior_id,es_demo,razonamiento,motivo_version) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)';
        $s=$pdo->prepare($sql);$s->execute([($demo?'DEMO-':'').'A-'.bin2hex(random_bytes(8)),$tipo==='organizacion'?$sujeto:null,$tipo==='cargo'?$sujeto:null,$tipo==='persona'?$sujeto:null,$atributo,$valor,$source,$sec,$cita,$localizador,$fecha,$estado,$vig,$serie,$version,$old?$id:null,$demo,$razon?:null,$motivo]);
        $newId=(int)$pdo->lastInsertId();
        // Las entidades son proyecciones del atributo actual, actualizadas en la MISMA transacción.
        $proyecciones=['cargo'=>['titulo_original'],'persona'=>['nombre'],'organizacion'=>['razon_social','nombre_comercial','dominio_oficial','alias_es','alias_en']];
        if (in_array($atributo,$proyecciones[$tipo],true)) {
            $s=$pdo->prepare('UPDATE '.$tipo.' SET '.$atributo.'=? WHERE id=?');$s->execute([$valor,$sujeto]);
        }
        $pdo->commit();return $newId;
    } catch (Throwable $e) { if($pdo->inTransaction()) $pdo->rollBack();throw $e; }
}
