<?php
// CLI: crea una base nueva; nunca elimina una base ni sobrescribe tablas.
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404);exit; }
$file=__DIR__.'/../app/config.local.php';
if(!is_file($file)) exit("Copia app/config.example.php a app/config.local.php y configura tus datos locales.\n");
$c=require $file;
if(!preg_match('/^preverix_[a-z0-9_]+$/',$c['database'])) exit("El nombre debe comenzar por preverix_ y contener letras minúsculas, números o _.\n");
$p=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';charset=utf8mb4',$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$name=$c['database'];
$p->exec('CREATE DATABASE IF NOT EXISTS `'.$name.'` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$p->exec('USE `'.$name.'`');
if($p->query('SHOW TABLES')->fetch()) exit("La base ya contiene tablas. No se modifica: usa otra base vacía.\n");
require __DIR__.'/sql-import.php';
foreach(['schema.sql','seed.sql'] as $file) {
 importarSQL($p,__DIR__.'/../database/'.$file);
 echo "Importado $file\n";
}
echo "Instalación terminada en $name. Abre la aplicación.\n";
