<?php
// Read-only HTTP verification. No login, configuration or indexing setting is changed.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/htaccess-renderer.php';
try{
    $origin=wc_htaccess_origin($argv[1]??'');$expected=null;$product=null;
    foreach(array_slice($argv,2) as $arg){
        if(str_starts_with($arg,'--expected='))$expected=substr($arg,11);
        elseif(str_starts_with($arg,'--product-path='))$product=substr($arg,15);
        else throw new InvalidArgumentException('Unknown verifier option.');
    }
    if(!in_array($expected,['enabled','disabled'],true))throw new InvalidArgumentException('Use --expected=enabled or --expected=disabled.');
    if($product!==null&&!preg_match('~^/product/[^?#\r\n]+$~',$product))throw new InvalidArgumentException('Supply a local /product/... path without query or fragment.');
    $fetch=static function(string $url):array {
        $headers=[];$curl=curl_init($url);
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>20,CURLOPT_USERAGENT=>'BFD-Indexing-Verification/1.0',CURLOPT_HEADERFUNCTION=>static function($curl,string $line)use(&$headers):int{
            if(str_starts_with($line,'HTTP/'))$headers=[];
            elseif(str_contains($line,':')){[$name,$value]=explode(':',$line,2);$headers[strtolower(trim($name))][]=trim($value);}
            return strlen($line);
        }]);
        $body=curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);$error=curl_errno($curl);curl_close($curl);
        if($body===false||$error)throw new RuntimeException('HTTP/TLS verification failed; certificate verification remains enabled.');
        return [$status,$headers,$body];
    };
    $failures=0;$check=static function(bool $ok,string $label)use(&$failures):void{echo ($ok?'PASS ':'FAIL ').$label.PHP_EOL;if(!$ok)$failures++;};
    $public=$fetch($origin.'/flowers-by-reids');
    if($product===null&&preg_match('~(?:https?://[^/"\s]+)?(/product/[^"\x27?\s<>]+)~',$public[2],$match))$product=html_entity_decode($match[1],ENT_QUOTES,'UTF-8');
    $paths=['/flowers-by-reids'];if($product!==null)$paths[]=$product;else $check(false,'Product URL not found; rerun with --product-path=/product/item/ID');
    foreach($paths as $path){
        [$status,$headers,$body]=$path==='/flowers-by-reids'?$public:$fetch($origin.$path);
        $directive=$expected==='enabled'?'index, follow':'noindex, nofollow, noarchive, nosnippet';
        $values=$headers['x-robots-tag']??[];
        $check($status===200&&$values===[$directive],$path.' public status/header '.$expected);
        foreach(['robots','googlebot'] as $name)$check(preg_match('~<meta\s+name=["\']'.$name.'["\']\s+content=["\']'.preg_quote($directive,'~').'["\']\s*/?>~i',$body)===1,$path.' '.$name.' metadata '.$expected);
    }
    foreach(['/wccms/settings-general.php','/wccms/does-not-exist.php','/login','/cart','/checkout.php','/purchase.php?order=invalid','/checkout-session.php','/stripe-webhook.php','/address-lookup.php','/truskacms/'] as $path){
        [$status,$headers]=$fetch($origin.$path);$value=implode(', ',$headers['x-robots-tag']??[]);
        $check(str_contains($value,'noindex')&&str_contains($value,'nofollow'),$path.' private header (HTTP '.$status.')');
    }
    [$status,,$body]=$fetch($origin.'/robots.txt');$check($status===200&&!preg_match('/^Disallow:[ \t]*\S/m',$body),'robots.txt permits fetching noindex directives');
    if($origin==='https://belfastflowerdelivery.com'){
        foreach(['http://belfastflowerdelivery.com','http://www.belfastflowerdelivery.com','https://www.belfastflowerdelivery.com'] as $alias){
            [$status,$headers]=$fetch($alias.'/flowers-by-reids?indexing-check=1');
            $check(in_array($status,[301,302,307,308],true)&&($headers['location'][0]??'')===$origin.'/flowers-by-reids?indexing-check=1',$alias.' redirects to HTTPS non-www, preserving path/query');
        }
    }
    exit($failures?1:0);
}catch(Throwable $error){fwrite(STDERR,$error instanceof InvalidArgumentException?$error->getMessage()."\n":'Verification could not complete: '.$error->getMessage()."\n");exit(2);}
