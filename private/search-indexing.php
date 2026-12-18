<?php
/** One fail-closed policy for HTML metadata and PHP response headers. */
const WC_SEARCH_BLOCKED = 'noindex, nofollow, noarchive, nosnippet';
function wc_search_site_key(): string {return (require __DIR__.'/commerce/delivery-config.php')['site_key'];}
function wc_search_decode_setting(mixed $raw): bool {return is_string($raw)&&json_decode($raw,true)===true;}
function wc_search_setting(PDO $db): bool {
    try{
        $q=$db->prepare("SELECT value_json FROM wc_settings WHERE site_key=? AND name='search.allow_indexing'");$q->execute([wc_search_site_key()]);
        $raw=$q->fetchColumn();return wc_search_decode_setting($raw);
    }catch(PDOException $error){error_log('Search indexing setting unavailable. Indexing disabled.');return false;}
}
function wc_search_environment_allows(array $site,array $server): bool {
    if(($site['environment']??'')!=='production')return false;
    $canonical=strtolower(parse_url($site['base_url']??'',PHP_URL_HOST)??'');
    $host=strtolower(preg_replace('/:[0-9]+$/','',$server['HTTP_HOST']??''));
    return $canonical!==''&&$host===$canonical&&!in_array($host,['dev-bfd.witecanvas.com','bfd.witecanvas.com','www.bfd.witecanvas.com'],true);
}
function wc_search_private_path(string $path): bool {
    $path=strtolower(rawurldecode(rawurldecode(explode('?',$path,2)[0])));
    $path='/'.ltrim($path,'/');
    if(preg_match('~^/(?:wccms|truskacms|api|cart|cartv2|basket|checkout|purchase|receipt|reciept|login|logout|signup|forgot|forgot-password|reset|reset-password|activate|myaccount|your-account-update|customer-order|your-order-view|payment|process|delete|deletecart|change-password|change-email|images1|sitemap-generator|updatemailchimp|subscribe|stripe_v7[.]39|jstiny)(?:/|$)~',$path))return true;
    return preg_match('~[.]php(?:/|$)~',$path)===1 && !preg_match('~^/inside[.]php(?:/|$)~',$path);
}
function wc_search_directive_for(bool $enabled,array $site,array $server,bool $public,int $status=200,array $query=[]): string {
    $productPath=is_string($query['url']??null)?$query['url']:($server['REQUEST_URI']??'');
    if(preg_match('~^/?product/[^/]+/0*44/?$~D',explode('?',rawurldecode($productPath),2)[0]))return WC_SEARCH_BLOCKED;
    $private=wc_search_private_path($server['REQUEST_URI']??'/')||wc_search_private_path($server['SCRIPT_NAME']??'/');
    if(is_string($query['url']??null))$private=$private||wc_search_private_path('/'.$query['url']);
    return $enabled&&$public&&!$private&&wc_search_environment_allows($site,$server)&&in_array($server['REQUEST_METHOD']??'GET',['GET','HEAD'],true)&&$status>=200&&$status<300?'index, follow':WC_SEARCH_BLOCKED;
}
function wc_search_configure(PDO $db): void {
    $GLOBALS['wc_search_context']=['enabled'=>wc_search_setting($db),'site'=>require __DIR__.'/site.php'];
}
function wc_search_directive(): string {
    $context=$GLOBALS['wc_search_context']??[];
    return wc_search_directive_for($context['enabled']??false,$context['site']??[],$_SERVER,!empty($GLOBALS['wc_search_public_page']),(int)(http_response_code()?:200),$_GET);
}
function wc_search_emit_header(): void {if(!headers_sent())header('X-Robots-Tag: '.wc_search_directive());}
function wc_search_bootstrap(): void {
    if(PHP_SAPI==='cli')return;
    // This default also covers DB/bootstrap errors and redirects before routing.
    header('X-Robots-Tag: '.WC_SEARCH_BLOCKED);
    header_register_callback('wc_search_emit_header');
}
function wc_search_meta(): string {
    $value=htmlspecialchars(wc_search_directive(),ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
    return '<meta name="robots" content="'.$value.'">'."\n".'<meta name="googlebot" content="'.$value.'">';
}
function wc_search_save(PDO $db,int $actor,bool $allowed,array $site,array $server): void {
    if(!wc_admin_can($db,$actor,'settings.manage'))throw new InvalidArgumentException('You do not have permission to manage settings.');
    if($allowed&&!wc_search_environment_allows($site,$server))throw new InvalidArgumentException('Search indexing can only be enabled on the production canonical host.');
    $db->beginTransaction();
    try{
        $q=$db->prepare("SELECT value_json FROM wc_settings WHERE site_key=? AND name='search.allow_indexing' FOR UPDATE");$q->execute([wc_search_site_key()]);
        $before=json_decode((string)$q->fetchColumn(),true)===true;
        wc_cart_query($db,"INSERT INTO wc_settings (site_key,name,value_json,updated_by) VALUES (?,'search.allow_indexing',?,?) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by)",[wc_search_site_key(),wc_json($allowed),$actor]);
        wc_audit($db,$actor,'settings.search_indexing','settings',wc_search_site_key(),['indexing_before'=>$before,'indexing_after'=>$allowed]);
        $db->commit();
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
