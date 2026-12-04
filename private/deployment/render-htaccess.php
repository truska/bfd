<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/htaccess-renderer.php';
try{
    $url=null;$configPath=null;$existingPath=null;$permanent=false;
    foreach(array_slice($argv,1) as $arg){
        if(str_starts_with($arg,'--site-config='))$configPath=substr($arg,14);
        elseif(str_starts_with($arg,'--existing='))$existingPath=substr($arg,11);
        elseif($arg==='--permanent')$permanent=true;
        elseif(!str_starts_with($arg,'--')&&$url===null)$url=$arg;
        else throw new InvalidArgumentException('Unknown or duplicate renderer argument.');
    }
    if($configPath!==null){
        if($url!==null||!is_file($configPath)||!is_readable($configPath))throw new InvalidArgumentException('Use either an HTTPS origin or a readable private --site-config file.');
        $site=require $configPath;$url=is_array($site)?($site['base_url']??null):null;
    }
    if(!is_string($url))throw new InvalidArgumentException('Supply an HTTPS origin or --site-config=/private/site.php.');
    if($existingPath!==null&&(!is_file($existingPath)||!is_readable($existingPath)))throw new InvalidArgumentException('Existing rules file is not readable.');
    echo wc_htaccess_render(file_get_contents(dirname(__DIR__,2).'/web/.htaccess'),$url,$existingPath===null?null:file_get_contents($existingPath),$permanent);
}catch(Throwable $error){fwrite(STDERR,$error instanceof InvalidArgumentException?$error->getMessage()."\n":"Unable to render rules. Check private file paths/configuration.\n");exit(2);}
