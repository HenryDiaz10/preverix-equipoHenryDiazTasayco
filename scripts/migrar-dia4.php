<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/sql-import.php';
function migrateDia4(PDO $p): void {
    $database=$p->query('SELECT DATABASE()')->fetchColumn();
    $add=function(string $table,string $column,string $ddl)use($p,$database):void {
        $s=$p->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=? AND table_name=? AND column_name=?');$s->execute([$database,$table,$column]);
        if(!(int)$s->fetchColumn())$p->exec('ALTER TABLE `'.$table.'` ADD COLUMN `'.$column.'` '.$ddl);
    };
    $add('vinculo','fin_anio','SMALLINT NULL CHECK (fin_anio IS NULL OR fin_anio BETWEEN 1900 AND 2100)');
    $add('cargo','es_vacante','BOOLEAN NOT NULL DEFAULT 0 CHECK (es_vacante IN (0,1))');
    $add('fuente','tipo_fuente',"ENUM('oficial_cliente','declaracion_profesional','tercero') NOT NULL DEFAULT 'tercero'");
    $add('organizacion','es_demo','BOOLEAN NOT NULL DEFAULT 0');
    $add('organizacion','codigo','VARCHAR(40) NULL UNIQUE');
    $add('cargo','estado_evidencia','VARCHAR(60) NULL');
    $add('cargo','vigencia','VARCHAR(30) NULL');
    $add('afirmacion','idioma_original',"ENUM('es','en') NULL");
    $add('afirmacion','traduccion_es','VARCHAR(4000) NULL');
    // Descubrir los nombres generados por MariaDB/MySQL sin asumir CONSTRAINT_1.
    $s=$p->prepare("SELECT tc.TABLE_NAME,tc.CONSTRAINT_NAME,cc.CHECK_CLAUSE FROM information_schema.TABLE_CONSTRAINTS tc JOIN information_schema.CHECK_CONSTRAINTS cc ON cc.CONSTRAINT_SCHEMA=tc.CONSTRAINT_SCHEMA AND cc.CONSTRAINT_NAME=tc.CONSTRAINT_NAME WHERE tc.CONSTRAINT_SCHEMA=? AND tc.CONSTRAINT_TYPE='CHECK' AND tc.TABLE_NAME IN ('persona','afirmacion')");$s->execute([$database]);
    $maria=str_contains($p->query('SELECT VERSION()')->fetchColumn(),'MariaDB');
    foreach($s->fetchAll(PDO::FETCH_ASSOC) as $c) {
        $clause=strtolower($c['CHECK_CLAUSE']);
        if(($c['TABLE_NAME']==='persona'&&str_contains($clause,'nombre'))||($c['TABLE_NAME']==='afirmacion'&&str_contains($clause,'atributo')&&str_contains($clause,'razon_social'))) {
            $name=str_replace('`','``',$c['CONSTRAINT_NAME']);$p->exec('ALTER TABLE `'.$c['TABLE_NAME'].'` DROP '.($maria?'CONSTRAINT':'CHECK').' `'.$name.'`');
        }
    }
    $checks=$p->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_TYPE='CHECK'")->fetchAll(PDO::FETCH_COLUMN);
    if(!in_array('d4_persona_nombre',$checks,true))$p->exec("ALTER TABLE persona ADD CONSTRAINT d4_persona_nombre CHECK (nombre LIKE 'Persona Ejemplo %' OR BINARY nombre LIKE 'DEMO %')");
    if(!in_array('d4_afirmacion_atributo',$checks,true))$p->exec("ALTER TABLE afirmacion ADD CONSTRAINT d4_afirmacion_atributo CHECK (atributo IN ('razon_social','nombre_comercial','dominio_oficial','alias_es','alias_en','titulo_original','nombre','especialidad','observacion','titulo','familia','nivel','sede','funcion','vinculo','canal','experiencia'))");
    $p->exec('ALTER TABLE cargo MODIFY familia VARCHAR(80) NOT NULL, MODIFY nivel VARCHAR(50) NOT NULL');
    importarSQL($p,__DIR__.'/../database/dia4.sql');
    $add('extraccion','origen_respuesta',"ENUM('api','cache') NOT NULL DEFAULT 'api'");
    // Conserva todos los controles del trigger original; agrega sujeto organización DEMO.
    $schema=file_get_contents(__DIR__.'/../database/schema.sql');
    preg_match('/CREATE TRIGGER afirmacion_validar_insert(.*?)END\$\$/s',$schema,$match);
    if(!$match)throw new RuntimeException('No se encontró el trigger base.');
    $trigger='CREATE TRIGGER afirmacion_validar_insert'.$match[1].'END';
    $trigger=str_replace('IF NEW.cargo_id IS NOT NULL THEN',"IF NEW.organizacion_id IS NOT NULL THEN SELECT es_demo INTO sujeto_demo FROM organizacion WHERE id=NEW.organizacion_id; END IF;\n IF NEW.cargo_id IS NOT NULL THEN",$trigger);
    $p->exec('DROP TRIGGER IF EXISTS afirmacion_validar_insert');$p->exec($trigger);
    preg_match('/CREATE TRIGGER afirmacion_inmutable(.*?)END\$\$/s',$schema,$immutable);
    if(!$immutable)throw new RuntimeException('No se encontró el trigger de inmutabilidad.');
    $update='CREATE TRIGGER afirmacion_inmutable'.$immutable[1].'END';
    $update=str_replace('IF NOT(BINARY NEW.codigo',"IF NOT(BINARY NEW.idioma_original <=> BINARY OLD.idioma_original) OR NOT(BINARY NEW.traduccion_es <=> BINARY OLD.traduccion_es) OR NOT(BINARY NEW.codigo",$update);
    $p->exec('DROP TRIGGER IF EXISTS afirmacion_inmutable');$p->exec($update);
    // Enmienda de metadatos de esquema; no cambia texto ni fechas de las fuentes.
    preg_match('/CREATE TRIGGER fuente_no_cambiar(.*?)END\$\$/s',$schema,$sourceTrigger);
    if(!$sourceTrigger)throw new RuntimeException('No se encontró el trigger de fuentes.');
    $p->exec('DROP TRIGGER IF EXISTS fuente_no_cambiar');
    try {$p->exec("UPDATE fuente SET tipo_fuente='oficial_cliente' WHERE es_demo=0 AND es_oficial_validada=1 AND tipo_fuente='tercero'");}
    finally {$p->exec('CREATE TRIGGER fuente_no_cambiar'.$sourceTrigger[1].'END');}
}
if(realpath($_SERVER['SCRIPT_FILENAME']??'')===__FILE__) {migrateDia4(db());echo "Migración Día 4 aplicada. No se borró evidencia ni historial.\n";}
