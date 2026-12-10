<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/../app/bootstrap.php';
$pdo=db();
foreach([
 ['vinculo','fin_anio','SMALLINT NULL CHECK (fin_anio IS NULL OR fin_anio BETWEEN 1900 AND 2100)'],
 ['cargo','es_vacante','BOOLEAN NOT NULL DEFAULT 0 CHECK (es_vacante IN (0,1))']
] as [$table,$column,$ddl]) {
 $s=$pdo->prepare('SELECT COUNT(*) FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?');$s->execute([$table,$column]);
 if(!(int)$s->fetchColumn())$pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $ddl");
}
echo "EXF-0061: fin_anio conserva precisión anual; es_vacante conserva la marca sin asignar titular.\n";
