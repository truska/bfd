<?php
function wc_ideal_http(string $path,array $query=[]): array {
    $config=wc_delivery_config();$key=trim(file_get_contents($config['ideal_key_file']));
    if(!preg_match('/^ak_[A-Za-z0-9]+$/D',$key))throw new RuntimeException('Address lookup key is unavailable.');
    $site=require dirname(__DIR__).'/site.php';$origin=$site['base_url'];
    $curl=curl_init('https://api.ideal-postcodes.co.uk/v1/'.$path.($query?'?'.http_build_query($query):''));
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>10,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_HTTPHEADER=>['Accept: application/json','Authorization: Bearer '.$key,'Origin: '.$origin,'Referer: '.$origin.'/'],CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
    $body=curl_exec($curl);$status=curl_getinfo($curl,CURLINFO_RESPONSE_CODE);curl_close($curl);
    $data=is_string($body)?json_decode($body,true):null;
    if(!is_array($data)||$status!==200||($data['code']??null)!==2000){
        error_log('Address lookup provider response '.(int)$status.' / '.(int)($data['code']??0));
        if($status===404)throw new InvalidArgumentException('No addresses were found for that postcode. You can enter the address manually.');
        throw new RuntimeException('Address lookup is temporarily unavailable. Please enter the address manually.');
    }
    return $data;
}
function wc_ideal_choices(PDO $db,string $postcode,int $page=0,?callable $transport=null,bool $billing=false): array {
    if($billing){
        $compact=strtoupper(preg_replace('/\s+/','',trim($postcode)));
        if(!preg_match('/^[A-Z]{1,2}\d[A-Z\d]?\d[A-Z]{2}$/D',$compact))throw new InvalidArgumentException('Please enter a complete UK postcode.');
        $postcode=substr($compact,0,-3).' '.substr($compact,-3);
    }else{$postcode=wc_cart_postcode($db,$postcode);} // Delivery lookups still require the local allowlist.
    if($page<0||$page>20)throw new InvalidArgumentException('Invalid address page.');
    if($transport!==null&&PHP_SAPI!=='cli')throw new LogicException('Test transport is CLI-only.');
    $cacheKey=($billing?'billing|':'').$postcode.'|'.$page;
    $cached=$_SESSION['wc_postcode_results'][$cacheKey]??null;
    if($cached&&$cached['expires']>time())return $cached['result'];
    $identity=hash('sha256','address-lookup:'.($_SERVER['REMOTE_ADDR']??'cli'));
    if((int)wc_cart_query($db,'SELECT COUNT(*) FROM wc_login_attempts WHERE identity_hash=? AND attempted_at>=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 1 HOUR)',[$identity])->fetchColumn()>=20)throw new InvalidArgumentException('Too many address searches. Please try later or enter the address manually.');
    wc_cart_query($db,'INSERT INTO wc_login_attempts (identity_hash) VALUES (?)',[$identity]);
    $data=$transport?$transport($postcode,$page):wc_ideal_http('postcodes/'.rawurlencode(str_replace(' ','',$postcode)),['context'=>'GBR','page'=>$page]);
    $choices=[];
    foreach($data['result']??[] as $row){
        if($billing){
            $address=['address1'=>trim($row['line_1']??''),'address2'=>trim(implode(', ',array_filter([$row['line_2']??'',$row['line_3']??'']))),'town'=>trim($row['post_town']??''),'postcode'=>strtoupper(trim($row['postcode']??'')),'country'=>'GB'];
            if(!$address['address1']||!$address['town']||$address['postcode']!==$postcode)continue;
            $choices[]=['label'=>wc_address_label($address),'address'=>$address];continue;
        }
        try{$address=wc_address_normalize($db,['address1'=>$row['line_1']??'','address2'=>$row['line_2']??'','address3'=>$row['line_3']??'','town'=>$row['post_town']??'','postcode'=>$row['postcode']??'','source'=>'ideal','provider_id'=>(string)($row['udprn']??$row['id']??'')]);}catch(InvalidArgumentException $error){continue;}
        if($address['postcode']!==$postcode)continue;
        $token=bin2hex(random_bytes(20));$_SESSION['wc_address_choices'][$token]=['expires'=>time()+14400,'address'=>$address];
        $choices[]=['token'=>$token,'label'=>wc_address_label($address),'address'=>$address];
    }
    if(!$choices)throw new InvalidArgumentException('No addresses were found for that postcode. You can enter the address manually.');
    // A short, per-visitor transaction cache avoids repeat lookups while building this basket.
    if(count($_SESSION['wc_postcode_results']??[])>30)$_SESSION['wc_postcode_results']=[];
    foreach($_SESSION['wc_address_choices']??[] as $token=>$entry)if($entry['expires']<time())unset($_SESSION['wc_address_choices'][$token]);
    $result=['postcode'=>$postcode,'choices'=>$choices,'next_page'=>count($data['result'])===100?$page+1:null];
    $_SESSION['wc_postcode_results'][$cacheKey]=['expires'=>time()+1800,'result'=>$result];return $result;
}
