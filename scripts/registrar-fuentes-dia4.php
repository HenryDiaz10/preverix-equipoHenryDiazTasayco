<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/../app/bootstrap.php';require __DIR__.'/../app/dia4/Service.php';
foreach(json_decode(file_get_contents(__DIR__.'/../tests/textos-dia4.json'),true,64,JSON_THROW_ON_ERROR) as $letter=>$source){$id=Dia4\Service::register($source);echo $letter.' · '.$source['codigo'].' · fuente #'.$id." registrada sin extracción ni datos precargados.\n";}
