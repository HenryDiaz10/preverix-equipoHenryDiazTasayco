<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$path=__DIR__.'/../app/config.local.php';$c=require $path;
if($c['username']==='preverix_exf0061'){echo "EXF-0061: la copia ya tiene cuenta dedicada.\n";exit;}
if(!in_array($c['host'],['127.0.0.1','localhost'],true)||$c['username']!=='root'||!preg_match('/^preverix_[a-z0-9_]+$/D',$c['database']))throw new RuntimeException('Solo configuración administrativa local de XAMPP. No modifica AlwaysData.');
$p=new PDO('mysql:host='.$c['host'].';port='.$c['port'].';charset=utf8mb4',$c['username'],$c['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$user='preverix_exf0061';$account=$p->quote($user)."@'127.0.0.1'";
$s=$p->prepare("SELECT COUNT(*) FROM mysql.user WHERE User=? AND Host='127.0.0.1'");$s->execute([$user]);
if((int)$s->fetchColumn())throw new RuntimeException('La cuenta ya existe. No se cambia su contraseña ni se revocan permisos de otro proceso.');
$password=bin2hex(random_bytes(24));
$p->exec('CREATE USER '.$account.' IDENTIFIED BY '.$p->quote($password));
$p->exec('GRANT SELECT, INSERT, UPDATE ON `'.$c['database'].'`.* TO '.$account);
$c['username']=$user;$c['password']=$password;
file_put_contents($path,"<?php\nreturn ".var_export($c,true).";\n");
echo "EXF-0061: solo esta copia usa preverix_exf0061 con SELECT, INSERT, UPDATE. Cuenta root y configuración del proyecto original conservadas. No se cambió AlwaysData.\n";
