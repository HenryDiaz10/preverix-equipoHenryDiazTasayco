<?php
declare(strict_types=1);
function importarSQL(PDO $p,string $file): void {
 $delimiter=';';$buffer='';
 foreach(file($file) as $line) {
   $line=preg_replace('/^\xEF\xBB\xBF/','',$line);
   if(preg_match('/^DELIMITER (.+)$/',trim($line),$m)) { $delimiter=$m[1];continue; }
   if(str_starts_with(trim($line),'--')) continue;
   $buffer.=$line;
   if(str_ends_with(trim($buffer),$delimiter)) {
     $sql=substr(rtrim($buffer),0,-strlen($delimiter));if(trim($sql)!=='')$p->exec($sql);$buffer='';
   }
 }
 if(trim($buffer)!=='')throw new RuntimeException('SQL incompleto al final del archivo.');
}
