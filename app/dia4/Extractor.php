<?php
declare(strict_types=1);
namespace Dia4;
require_once __DIR__.'/Schema.php';
require_once __DIR__.'/Environment.php';
final class Extractor {
    public function __construct(private ?\Closure $transport=null) {}
    /** Un máximo de dos llamadas. Solo se reintenta un incumplimiento VR-1. */
    public function extract(array $source,?\Closure $onInvalid=null): array {
        $env=Environment::load();$provider=$env['AI_PROVIDER']??'gemini';
        $version=$env['EXTRACTOR_PROMPT']??'extractor_v1.md';
        if(!preg_match('/^extractor_v[1-9][0-9]*\.md$/D',$version))throw new \DomainException('Versión de prompt inválida.');
        $prompt=file_get_contents(dirname(__DIR__,2).'/prompts/'.$version);
        if($prompt===false)throw new \RuntimeException('No existe el prompt configurado.');
        $feedback='';
        for($attempt=1;$attempt<=2;$attempt++) {
            $raw=$this->transport?($this->transport)($attempt):$this->request($provider,$env,$prompt,$source,$feedback);
            try {return ['data'=>Schema::validate($raw),'raw'=>$raw,'provider'=>$provider,'model'=>$provider==='groq'?($env['GROQ_MODEL']??'openai/gpt-oss-120b'):($env['GEMINI_MODEL']??'gemini-3.5-flash-lite'),'prompt'=>$version,'attempts'=>$attempt];}
            catch(\DomainException $e){if($onInvalid)$onInvalid($raw,$attempt,$e->getMessage());if($attempt===2)throw $e;$feedback='La respuesta anterior incumplió el esquema. Devuelve solamente el objeto completo con todos los campos y tipos exactos.';}
        }
        throw new \LogicException('Inalcanzable');
    }
    private function request(string $provider,array $env,string $prompt,array $source,string $feedback): string {
        $input=json_encode(['codigo'=>$source['codigo'],'tipo'=>$source['tipo_fuente'],'fecha_dato'=>$source['fecha_dato'],'es_demo'=>(bool)$source['es_demo'],'texto'=>$source['texto_saneado']],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        if($provider==='gemini') {
            $key=$env['GEMINI_API_KEY']??'';$model=$env['GEMINI_MODEL']??'gemini-3.5-flash-lite';
            if(!preg_match('/^[a-zA-Z0-9._-]+$/D',$model))throw new \DomainException('Modelo Gemini inválido.');
            $url='https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent';
            $headers=['x-goog-api-key: '.$key];
            $body=['systemInstruction'=>['parts'=>[['text'=>$prompt]]],'contents'=>[['role'=>'user','parts'=>[['text'=>$input.($feedback?"\n".$feedback:'')]]]],'generationConfig'=>['temperature'=>0,'maxOutputTokens'=>12000,'responseMimeType'=>'application/json','responseJsonSchema'=>Schema::json()]];
        } elseif($provider==='groq') {
            $key=$env['GROQ_API_KEY']??'';$url='https://api.groq.com/openai/v1/chat/completions';$headers=['Authorization: Bearer '.$key];
            $body=['model'=>$env['GROQ_MODEL']??'openai/gpt-oss-120b','temperature'=>0,'messages'=>[['role'=>'system','content'=>$prompt],['role'=>'user','content'=>$input.($feedback?"\n".$feedback:'')]],'response_format'=>['type'=>'json_schema','json_schema'=>['name'=>'preverix_extractor','strict'=>true,'schema'=>Schema::json()]]];
        } else throw new \DomainException('Proveedor inválido; usa gemini o groq.');
        if($key===''||str_contains($key,"\n")||str_contains($key,"\r"))throw new \DomainException('Configura la clave de '.$provider.' en .env. Nunca se muestra ni se guarda en la bitácora.');
        $ch=curl_init($url);curl_setopt_array($ch,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>15,CURLOPT_TIMEOUT=>100,CURLOPT_HTTPHEADER=>array_merge(['Content-Type: application/json'],$headers),CURLOPT_POSTFIELDS=>json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)]);
        $response=curl_exec($ch);$status=curl_getinfo($ch,CURLINFO_HTTP_CODE);$failed=curl_errno($ch);curl_close($ch);
        if($failed||$response===false)throw new \RuntimeException('No se pudo contactar al proveedor. Revisa conexión y certificado TLS; no se desactiva su validación.');
        if($status===429)throw new \RuntimeException('Cuota o límite temporal del proveedor (HTTP 429). Si Gemini agotó su cuota, configura Groq en .env y declara la contingencia. No se cambió de proveedor automáticamente.');
        if($status<200||$status>=300)throw new \RuntimeException('El proveedor rechazó la solicitud (HTTP '.$status.'). Revisa clave, modelo y configuración.');
        $json=json_decode($response,true,64,JSON_THROW_ON_ERROR);
        if($provider==='groq')return (string)($json['choices'][0]['message']['content']??'');
        return implode('',array_map(fn($p)=>(string)($p['text']??''),$json['candidates'][0]['content']['parts']??[]));
    }
}
