<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/dia4/Environment.php';$env=Dia4\Environment::load();
$key=$env['GEMINI_API_KEY']??'';if($key==='')exit("Falta clave local.\n");
$ch=curl_init('https://generativelanguage.googleapis.com/v1beta/models?pageSize=100');
curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>25,CURLOPT_HTTPHEADER=>['x-goog-api-key: '.$key]]);
$raw=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);echo 'HTTP '.$status."\n";
if($status!==200)exit(1);
$json=json_decode($raw,true);foreach($json['models']??[] as $m)if(in_array('generateContent',$m['supportedGenerationMethods']??[],true)&&str_contains($m['name'],'flash')&&!preg_match('/image|audio|tts|live/',$m['name']))echo $m['name']."\n";
