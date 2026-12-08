<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';require __DIR__.'/../app/dia4/Environment.php';
$c=require __DIR__.'/../app/config.local.php';$envPath=__DIR__.'/../.env';
if(!is_file($envPath))copy(__DIR__.'/../.env.example',$envPath);
$env=Dia4\Environment::load();$database=$c['database'];
if(!preg_match('/^preverix_[a-z0-9_]+$/D',$database))exit("Nombre de base no permitido.\n");
$user=$env['MCP_DB_USER']??'preverix_mcp';
if(!preg_match('/^preverix_mcp(?:_[a-z0-9]+)?$/D',$user))exit("Usa un usuario propio preverix_mcp o preverix_mcp_sufijo.\n");
$password=$env['MCP_DB_PASSWORD']??'';if($password==='')$password=bin2hex(random_bytes(24));
$p=db();$account=$p->quote($user)."@'127.0.0.1'";
$exists=$p->prepare("SELECT COUNT(*) FROM mysql.user WHERE User=? AND Host='127.0.0.1'");$exists->execute([$user]);
if(!(int)$exists->fetchColumn())$p->exec('CREATE USER '.$account.' IDENTIFIED BY '.$p->quote($password));
else {
    // No altera cuentas existentes: solo admite las ya dedicadas a SELECT sobre esta base.
    $grants=$p->query('SHOW GRANTS FOR '.$account)->fetchAll(PDO::FETCH_COLUMN);
    foreach($grants as $grant)if(!str_starts_with($grant,'GRANT USAGE ON *.* TO ')&&!str_starts_with($grant,'GRANT SELECT ON `'.$database.'`.* TO '))throw new RuntimeException('La cuenta existe con otros permisos. Configura otro nombre propio; no se modificó.');
    $p->exec('ALTER USER '.$account.' IDENTIFIED BY '.$p->quote($password));
}
$p->exec('GRANT SELECT ON `'.$database.'`.* TO '.$account);
$text=file_get_contents($envPath);
foreach(['MCP_DB_HOST'=>$c['host'],'MCP_DB_PORT'=>(string)$c['port'],'MCP_DB_DATABASE'=>$database,'MCP_DB_USER'=>$user,'MCP_DB_PASSWORD'=>$password] as $key=>$value){$pattern='/^'.preg_quote($key,'/').'=.*$/m';$text=preg_match($pattern,$text)?preg_replace_callback($pattern,fn()=>$key.'='.$value,$text):$text."\n".$key.'='.$value;}
file_put_contents($envPath,$text);
echo "Usuario MCP propio creado o comprobado con SELECT únicamente. Credencial guardada en .env, nunca impresa.\n";
