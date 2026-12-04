<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require_once __DIR__.'/bootstrap.php';
try{
    $args=['previous'=>'','successor'=>'','reason'=>''];$apply=false;
    foreach(array_slice($argv,1) as $arg){
        if($arg==='--apply'){$apply=true;continue;}
        if(!preg_match('/^--(previous|successor|reason)=(.*)$/D',$arg,$match))throw new InvalidArgumentException('Use --previous=REFERENCE --successor=REFERENCE --reason=billing_changed [--apply].');
        $args[$match[1]]=$match[2];
    }
    $result=wc_checkout_reconcile($conn,$args['previous'],$args['successor'],$args['reason'],$apply);
    echo ($apply?($result['applied']?'Applied':'Already recorded'):'PREVIEW ONLY — no records changed')."\nPrevious: ".$result['previous']."\nSuccessor: ".$result['successor']."\nBasket: ".$result['cart_id']."\nReason: ".$result['reason']."\nChanged snapshot groups: ".implode(', ',$result['changes'])."\n";
}catch(Throwable $error){fwrite(STDERR,$error instanceof InvalidArgumentException?$error->getMessage()."\n":"Checkout reconciliation failed; inspect private server logs.\n");exit(1);}
