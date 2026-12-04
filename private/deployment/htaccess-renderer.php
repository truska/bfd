<?php
function wc_htaccess_origin(string $url): string {
    $parts=parse_url($url);
    if(!is_array($parts)||($parts['scheme']??'')!=='https'||!filter_var($parts['host']??'',FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)||isset($parts['user'])||isset($parts['pass'])||isset($parts['query'])||isset($parts['fragment'])||!in_array($parts['path']??'',['','/'],true)||isset($parts['port'])&&($parts['port']<1||$parts['port']>65535))throw new InvalidArgumentException('Supply an HTTPS origin without path, query or credentials.');
    return 'https://'.strtolower($parts['host']).(isset($parts['port'])?':'.$parts['port']:'');
}
function wc_htaccess_section(string $source,string $name): string {
    $pattern='~^# BEGIN BFD '.preg_quote($name,'~').'\R.*?^# END BFD '.preg_quote($name,'~').'$~ms';
    if(preg_match_all($pattern,$source,$matches)!==1)throw new InvalidArgumentException('Expected one managed '.$name.' block. For an emergency/unmarked live file, render a separate candidate and manually reconcile the diff first.');
    return $matches[0][0];
}
/** Recognize only the exact emergency format reviewed from live; leave all other rules alone. */
function wc_htaccess_adopt_emergency(string $existing,string $url): string {
    $prefix=<<<'RULES'
# Public storefront is indexable; CMS and transaction endpoints remain private.
<IfModule mod_setenvif.c>
    SetEnvIf Request_URI "^/(wccms(?:/|$)|(?:cart|cartv2|checkout|purchase)(?:[./]|$)|(?:checkout-session|stripe-webhook|address-lookup|cart-add)\.php(?:/|$))" wc_private_robots
</IfModule>
<IfModule mod_headers.c>
    Header always set X-Robots-Tag "noindex, nofollow, noarchive, nosnippet" env=wc_private_robots
</IfModule>
RULES;
    $existing=str_replace("\r\n","\n",$existing);
    $start=strpos($existing,'# Enforce the live HTTPS origin, including non-www hostname.');
    $end=strpos($existing,'RewriteRule ^cart/?$');
    if($url!=='https://belfastflowerdelivery.com'||!str_starts_with($existing,$prefix)||$start===false||$end===false||$end<=$start)throw new InvalidArgumentException('Unrecognized unmarked live rules. Render a separate candidate and reconcile manually; no existing file was changed.');
    $legacy=substr($existing,$start,$end-$start);
    $directives=implode("\n",array_filter(array_map('trim',explode("\n",$legacy)),static fn($line)=>$line!==''&&!str_starts_with($line,'#')));
    $expected=<<<'RULES'
RewriteCond %{HTTPS} !=on [OR]
RewriteCond %{HTTP_HOST} !^belfastflowerdelivery\.com$ [NC]
RewriteRule ^ https://belfastflowerdelivery.com%{REQUEST_URI} [R=302,L,NE]
RewriteRule ^(?:index\.(?:html?|php|asp)|home(?:\.html?)?)?$ https://belfastflowerdelivery.com/flowers-by-reids [R=302,L]
RewriteRule ^cartv2(?:/.*)?$ https://belfastflowerdelivery.com/cart [R=302,L]
RULES;
    if($directives!==$expected)throw new InvalidArgumentException('Live canonical rules differ from the reviewed emergency file. Review the diff manually; no existing file was changed.');
    $existing=str_replace($legacy,"# BEGIN BFD CANONICAL\n".$legacy."# END BFD CANONICAL\n\n",$existing);
    return substr_replace($existing,"# BEGIN BFD INDEXING\n".$prefix."\n# END BFD INDEXING",0,strlen($prefix));
}
function wc_htaccess_render(string $template,string $url,?string $existing=null,bool $permanent=false): string {
    $origin=wc_htaccess_origin($url);$host=substr($origin,8);$status=$permanent?301:302;
    $canonical="# BEGIN BFD CANONICAL\n# HTTPS and the configured canonical host (including its port, if any).\nRewriteCond %{HTTPS} !=on [OR]\nRewriteCond %{HTTP_HOST} !^".preg_quote($host,'~')."$ [NC]\nRewriteRule ^ ".$origin."%{REQUEST_URI} [R=$status,L,NE]\n\n# Existing home and retired basket destinations.\nRewriteRule ^(?:index\\.(?:html?|php|asp)|home(?:\\.html?)?)?$ ".$origin."/flowers-by-reids [R=$status,L]\nRewriteRule ^cartv2(?:/.*)?$ ".$origin."/cart [R=$status,L]\n# END BFD CANONICAL";
    $target=$existing??$template;
    if($existing!==null&&!str_contains($existing,'# BEGIN BFD INDEXING')&&!str_contains($existing,'# BEGIN BFD CANONICAL'))$target=wc_htaccess_adopt_emergency($existing,$origin);
    foreach(['INDEXING','CANONICAL'] as $name){
        $old=wc_htaccess_section($target,$name);
        $new=$name==='CANONICAL'?$canonical:wc_htaccess_section($template,'INDEXING');
        $target=str_replace($old,$new,$target);
    }
    $outside=str_replace(wc_htaccess_section($target,'INDEXING'),'',$target);
    if(preg_match('/^\s*Header\s+(?:(?:always|onsuccess)\s+)?(?:set|add|append|merge|setifempty)\s+X-Robots-Tag\b/im',$outside))throw new InvalidArgumentException('Unmanaged robots header found outside the reviewed block. Reconcile it manually before deployment.');
    if(parse_url($origin,PHP_URL_HOST)==='belfastflowerdelivery.com'&&preg_match('~https?://(?:dev-bfd|(?:www[.])?bfd)[.]witecanvas[.]com~i',$target))throw new InvalidArgumentException('Development/staging redirect remains in live rules. Reconcile it manually.');
    return $target;
}
