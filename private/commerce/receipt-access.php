<?php
/** Receipt-only bearer links; authenticated encryption prevents reading or changing their scope. */
function wc_receipt_key(): string {
    $hex=trim(file_get_contents(__DIR__.'/receipt-link.key'));
    if(!preg_match('/^[a-f0-9]{64}$/D',$hex))throw new RuntimeException('Receipt link key unavailable.');
    return hex2bin($hex);
}
function wc_receipt_token(string $public,int $expires): string {
    if(!preg_match('/^[a-f0-9]{32}$/D',$public))throw new InvalidArgumentException('Invalid receipt reference.');
    $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
    $payload=json_encode(['scope'=>'receipt.read','order'=>$public,'expires'=>$expires],JSON_THROW_ON_ERROR);
    return sodium_bin2base64($nonce.sodium_crypto_secretbox($payload,$nonce,wc_receipt_key()),SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
}
function wc_receipt_reference(string $token): ?string {
    if(strlen($token)>512||!preg_match('/^[A-Za-z0-9_-]+$/D',$token))return null;
    try{
        $raw=sodium_base642bin($token,SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        if(strlen($raw)<=SODIUM_CRYPTO_SECRETBOX_NONCEBYTES+SODIUM_CRYPTO_SECRETBOX_MACBYTES)return null;
        $payload=sodium_crypto_secretbox_open(substr($raw,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),substr($raw,0,SODIUM_CRYPTO_SECRETBOX_NONCEBYTES),wc_receipt_key());
        if($payload===false)return null;
        $data=json_decode($payload,true,512,JSON_THROW_ON_ERROR);
        if(($data['scope']??null)!=='receipt.read'||!is_int($data['expires']??null)||$data['expires']<=time()||!is_string($data['order']??null)||!preg_match('/^[a-f0-9]{32}$/D',$data['order']))return null;
        return $data['order'];
    }catch(SodiumException|JsonException $error){return null;}
}
function wc_receipt_url(string $public): string {
    $site=require dirname(__DIR__).'/site.php';
    return $site['base_url'].'/purchase.php?receipt='.rawurlencode(wc_receipt_token($public,time()+365*86400));
}
