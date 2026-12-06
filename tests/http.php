<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
date_default_timezone_set('America/Lima');
$base='http://127.0.0.1:8083/';$cookie=tempnam(sys_get_temp_dir(),'preverix_http_');$rows=[];$fails=0;
function request(string $path,array $data=[]): array {
 global $base,$cookie;$ch=curl_init($base.$path);
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,CURLOPT_COOKIEFILE=>$cookie,CURLOPT_COOKIEJAR=>$cookie]);
 if($data)curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_POSTFIELDS=>http_build_query($data)]);
 $body=curl_exec($ch);if($body===false)throw new RuntimeException(curl_error($ch));$code=curl_getinfo($ch,CURLINFO_HTTP_CODE);curl_close($ch);return [$code,$body];
}
function verify(string $name,bool $ok): void {global $rows,$fails;$rows[]=[$name,$ok];if(!$ok)$fails++;echo ($ok?'PASS ':'FAIL ').$name."\n";}
try {
 foreach(['expediente'=>'Ficha de expediente','directorio'=>'18 registros','detalle&tipo=cargo&id=1'=>'Gerente de cadena de suministro','afirmacion'=>'Fuente primaria'] as $path=>$needle){[$code,$html]=request('?page='.$path);verify('GET '.$path,$code===200&&str_contains($html,$needle));}
 [$code,$html]=request('?page=directorio&vacios=1');verify('V3: cargos sin titular y personas sin cargo en HTTP',$code===200&&str_contains($html,'Sin titular')&&str_contains($html,'Sin cargo conocido')&&str_contains($html,'6 resultados'));
 [$code,$html]=request('?page=directorio&familia=Compras%20de%20bienes&nivel=Profesional');verify('Filtros combinados familia y nivel',$code===200&&str_contains($html,'2 resultados'));
 [$code,$html]=request('?page=directorio&estado_evidencia=Sugerido%20por%20PREVERIX');verify('V5: sugerencias con texto y estilo distintos',$code===200&&str_contains($html,'inference-row')&&str_contains($html,'Inferencia, no hecho confirmado'));
 [$code,$html]=request('?page=detalle&tipo=organizacion&id=1');verify('P3: tres enlaces oficiales y dos fechas',$code===200&&str_contains($html,'terminos-terminos-y-condiciones')&&str_contains($html,'accesos-directos-suppliers')&&str_contains($html,'Fecha de consulta')&&str_contains($html,'No documentada'));
 [$code,$html]=request('?page=detalle&fuente=4');verify('Fuente DEMO enlazada y consultable',$code===200&&str_contains($html,'ESCENARIO SIMULADO')&&str_contains($html,'demo://escenario-1'));
 [$code,$html]=request('?page=afirmacion');preg_match('/name="csrf" value="([a-f0-9]+)"/',$html,$m);$token=$m[1]??'';
 $data=['csrf'=>$token,'sujeto'=>'cargo:1','atributo'=>'observacion','valor'=>'Supply Chain Manager','fuente_id'=>'','texto_literal'=>'Supply Chain Manager','localizador'=>'Escenario DEMO','estado_evidencia'=>'Confirmado por el cliente','vigencia'=>'vigencia pendiente','motivo_version'=>'Prueba negativa HTTP'];
 [$code,$html]=request('?page=afirmacion',$data);verify('V1: POST sin fuente rechazado por PHP (422)',$code===422&&str_contains($html,'Selecciona una fuente'));
 [$code,$html]=request('?page=afirmacion',array_replace($data,['fuente_id'=>1]));verify('POST DEMO con fuente real rechazado (422)',$code===422&&str_contains($html,'cita debe aparecer literalmente'));
 [$code,$html]=request('?page=afirmacion',array_replace($data,['csrf'=>'invalido']));verify('Protección CSRF rechaza token ajeno',$code===422&&str_contains($html,'sesión del formulario'));
 [$code,$html]=request('?page=expediente',['csrf'=>$token,'expediente_id'=>1,'organizacion_id'=>1,'pais'=>'','oferta'=>'FRP','objetivo'=>'Prueba']);verify('P1: POST sin país rechazado (422)',$code===422&&str_contains($html,'Completa pais'));
 [$code,$html]=request('?page=detalle&tipo=cargo&id=99999');verify('Detalle inexistente responde 404',$code===404&&str_contains($html,'no encontrado'));
 [$code,$html]=request('config.local.php');verify('Configuración fuera de la raíz pública (404)',$code===404&&!str_contains($html,"'password'"));
}catch(Throwable $e){verify('Conexión HTTP: '.$e->getMessage(),false);}
finally {
 unlink($cookie);
 $out="# Verificación HTTP del Día 3\n\nEjecución real: ".date('Y-m-d H:i:s')." America/Lima. Aplicación PHP real en 127.0.0.1:8083. Todas las escrituras de esta prueba son intentos rechazados.\n\n| Comprobación | Resultado |\n|---|---|\n";
 foreach($rows as [$name,$ok])$out.='| '.$name.' | '.($ok?'PASS':'FAIL')." |\n";
 $out.="\n".count($rows)." comprobaciones; $fails fallos.\n";file_put_contents(__DIR__.'/../docs/pruebas-http-dia3.md',$out);
}
exit($fails?1:0);
