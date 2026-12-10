<?php
declare(strict_types=1);
require_once __DIR__.'/../app/bootstrap.php';
require_once __DIR__.'/../app/dia4/Service.php';
require_once __DIR__.'/../app/dia5/Tools.php';
require_once __DIR__.'/../app/dia5/Auditor.php';
$out=['codigo'=>'EXF-0061','fecha'=>date(DATE_ATOM)];
try {
    $pdo=db();
    $out['app']=one('SELECT CURRENT_USER() usuario, DATABASE() base, NOW() fecha');
    // SHOW GRANTS puede incluir un hash de autenticación en MariaDB: se elimina antes de exportar.
    $clean=static fn($r)=>array_map(static fn($s)=>preg_replace("/IDENTIFIED BY PASSWORD '[^']*'/",'IDENTIFIED BY PASSWORD [OMITIDO]',(string)$s),array_values($r));
    $out['grants_app']=array_map($clean,query('SHOW GRANTS'));
    $ro=Dia5\Tools::readonlyDb();
    $out['mcp']=$ro->query('SELECT CURRENT_USER() usuario, DATABASE() base')->fetch();
    $out['grants_mcp']=array_map($clean,$ro->query('SHOW GRANTS')->fetchAll());
    $out['conteos']=one('SELECT (SELECT COUNT(*) FROM fuente) fuentes,(SELECT COUNT(*) FROM afirmacion) afirmaciones,(SELECT COUNT(*) FROM persona) personas');
    $out['personas']=query('SELECT id,codigo,nombre FROM persona');
    $out['fuente_schema']=one('SHOW CREATE TABLE fuente');
    $out['auditoria']=Dia5\Auditor::auditar($pdo,1);
}catch(Throwable $e){$out['error']=$e instanceof PDOException?'Conexión SQL o privilegios no disponibles: código '.$e->getCode():$e->getMessage();}
try { safeText('Contacto: demo.exf-0061@correo-personal.pe · celular 9XX XXX XXX.'); $out['registro_original']='aceptaría O5'; }
catch(Throwable $e){$out['registro_original']=$e->getMessage();}
$json=json_encode($out,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
file_put_contents(__DIR__.'/../docs/examen-final/'.($argv[1]??'inspeccion-inicial.json'),$json);
echo $json,"\n";
