<?php
declare(strict_types=1);
namespace Examen;
require_once dirname(__DIR__).'/dia4/Service.php';
/** Registro MANUAL revisable desde P4; no representa una salida del modelo. */
final class Manual0061 {
 public static function sourceText(): string {return trim(file_get_contents(dirname(__DIR__,2).'/docs/examen-final/fuente_EXF-0061.txt'));}
 public static function register(): array {
  $source=\Dia4\Service::register(['codigo'=>'DEMO-F-EXF-0061','titulo'=>'EXF-0061 · Portal de empleo simulado, no oficial','texto_saneado'=>self::sourceText(),'tipo_fuente'=>'tercero','es_demo'=>'1','fecha_dato'=>'']);
  $p=\db();$p->beginTransaction();
  try {
   $org=\one("SELECT id FROM organizacion WHERE codigo='DEMO-ORG-D4'");
   if(!$org){$p->exec("INSERT INTO organizacion(razon_social,nombre_comercial,alias_es,alias_en,dominio_oficial,es_demo,codigo) VALUES('Organización DEMO del caso','Compañía DEMO','Compañía DEMO','DEMO company','demo.invalid',1,'DEMO-ORG-D4')");$org=['id'=>(int)$p->lastInsertId()];}
   $cargo=self::cargo((int)$org['id'],'Head ofMaintenancePlanning','en','Jefe de Planificación de Mantenimiento',true);
   $oldCargo=self::cargo((int)$org['id'],'Jefe de Confiabilidad','es',null,false);
   $p7=self::person('DEMO-P-07');$p11=self::person('DEMO-P-11');
   $lines=explode("\n",self::sourceText());
   $claims=[
    ['O1','cargo',$cargo,'titulo_original','Head ofMaintenancePlanning','Reportado por tercero','vigencia pendiente',null,'en','Jefe de Planificación de Mantenimiento'],
    ['O2','persona',$p7,'observacion','Vínculo histórico con Jefe de Confiabilidad hasta 2024; no acredita cargo actual.','Reportado por tercero','histórico','Solo se conoce el año final 2024: fin_anio=2024; fecha_fin exacta desconocida.','es',null],
    ['O3','persona',$p7,'observacion','Hipótesis: DEMO-P-07 sería quien aprueba compras de revestimientos PRFV.','Sugerido por PREVERIX','vigencia pendiente','O3 dice «Según colegas» y «sería»: no es autoridad de compra confirmada. Verificar por canal oficial.','es',null],
    ['O4','persona',$p11,'observacion','12 años de experiencia en mantenimiento de chancadoras.','Reportado por tercero','vigencia pendiente','Experiencia no equivale a cargo ni a poder de compra.','es',null]
   ];
   $ids=[];
   foreach($claims as $i=>[$obs,$type,$id,$attribute,$value,$state,$validity,$reason,$lang,$translation]) {
    $code='DEMO-AF-EXF-0061-'.$obs;
    if($exists=\one('SELECT id FROM afirmacion WHERE codigo=?',[$code])){$ids[$obs]=(int)$exists['id'];continue;}
    \safeText($value);$quote=trim(substr($lines[$i],4));
    if(!str_contains(self::sourceText(),$quote))throw new \DomainException('La cita manual debe existir en la fuente.');
    $s=$p->prepare('INSERT INTO afirmacion(codigo,cargo_id,persona_id,atributo,valor,fuente_id,texto_literal,localizador,fecha_dato,estado_evidencia,vigencia,serie_id,es_demo,razonamiento,motivo_version,idioma_original,traduccion_es) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,1,?,?,?,?)');
    $s->execute([$code,$type==='cargo'?$id:null,$type==='persona'?$id:null,$attribute,$value,$source,$quote,$obs.' de DEMO-F-EXF-0061',null,$state,$validity,'EXF-0061-'.$obs,$reason,'EXF-0061: registro manual revisado en P4; separado de la salida IA',$lang,$translation]);
    $ids[$obs]=(int)$p->lastInsertId();
   }
   if(!\one("SELECT id FROM vinculo WHERE codigo='DEMO-V-EXF-0061-O2'")) {
    $s=$p->prepare("INSERT INTO vinculo(codigo,organizacion_id,persona_id,cargo_id,fecha_inicio,fecha_fin,fin_anio,es_demo) VALUES('DEMO-V-EXF-0061-O2',?,?,?,NULL,NULL,2024,1)");$s->execute([$org['id'],$p7,$oldCargo]);
   }
   $p->commit();return ['fuente_id'=>$source,'afirmaciones'=>$ids,'persona7'=>$p7,'persona11'=>$p11,'cargo_vacante'=>$cargo,'origen'=>'Registro manual de O1–O4, no extracción IA'];
  }catch(\Throwable $e){if($p->inTransaction())$p->rollBack();throw $e;}
 }
 private static function person(string $code): int {
  if($r=\one('SELECT id FROM persona WHERE codigo=?',[$code]))return (int)$r['id'];
  $p=\db();$s=$p->prepare('INSERT INTO persona(codigo,nombre,es_demo) VALUES(?,?,1)');$s->execute([$code,'Persona Ejemplo EXF-0061 '.$code]);return (int)$p->lastInsertId();
 }
 private static function cargo(int $org,string $title,string $lang,?string $translation,bool $vacant): int {
  if($r=\one('SELECT id FROM cargo WHERE organizacion_id=? AND titulo_original=?',[$org,$title])) {
   if($vacant)\db()->prepare('UPDATE cargo SET es_vacante=1 WHERE id=?')->execute([$r['id']]);return (int)$r['id'];
  }
  $p=\db();$s=$p->prepare("INSERT INTO cargo(codigo,organizacion_id,titulo_original,idioma_original,traduccion_es,familia,nivel,es_demo,estado_evidencia,vigencia,es_vacante) VALUES(?,?,?,?,?,'Sin determinar','Sin determinar',1,'Reportado por tercero','vigencia pendiente',?)");
  $s->execute(['DEMO-C-EXF-0061-'.($vacant?'O1':'O2'),$org,$title,$lang,$translation,(int)$vacant]);return (int)$p->lastInsertId();
 }
}
