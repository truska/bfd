<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Render to stdout for review; never overwrites the current site's rules.
$url=$argv[1]??'';
$parts=parse_url($url);
if(!is_array($parts)||($parts['scheme']??'')!=='https'||!filter_var($parts['host']??'',FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)
    ||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])
    ||!in_array($parts['path']??'',['','/'],true)){
    fwrite(STDERR,"Supply an HTTPS origin, e.g. https://staging.example.com (no path/query/credentials).\n");exit(2);
}
$origin='https://'.$parts['host'].(isset($parts['port'])?':'.$parts['port']:'');
$source=file_get_contents(dirname(__DIR__,2).'/web/.htaccess');
$result=str_replace('https://dev-bfd.witecanvas.com:28086',$origin,$source,$count);
if($count!==3){fwrite(STDERR,"Expected exactly three development redirects; review rules before rendering.\n");exit(1);}
echo $result;
