<?php
declare(strict_types=1);
namespace Dia4;
final class Environment {
    public static function load(): array {
        $file=dirname(__DIR__,2).'/.env';$env=[];
        foreach(is_file($file)?file($file,FILE_IGNORE_NEW_LINES):[] as $line) {
            $line=trim($line);if($line===''||str_starts_with($line,'#')||!str_contains($line,'='))continue;
            [$key,$value]=explode('=',$line,2);$env[trim($key)]=trim(trim($value),"\"'");
        }
        return $env;
    }
}
