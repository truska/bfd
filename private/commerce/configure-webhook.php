<?php
// CLI-only setup for this environment's own test webhook. Other endpoints are untouched.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
$config=wc_config();$stripe=wc_stripe();
$requiredEvents=['checkout.session.completed','checkout.session.async_payment_succeeded','checkout.session.async_payment_failed','checkout.session.expired','payment_intent.payment_failed','refund.created','refund.updated','refund.failed','charge.refunded'];
if(!empty($config['stripe_webhook_id'])&&!empty($config['stripe_webhook_secret'])){
    $existing=$stripe->webhookEndpoints->retrieve($config['stripe_webhook_id']);
    if($existing->url===wc_url('/stripe-webhook.php')&&$existing->status==='enabled'){
        $enabled=$existing->enabled_events;
        if(!in_array('*',$enabled,true)&&array_diff($requiredEvents,$enabled)){$stripe->webhookEndpoints->update($existing->id,['enabled_events'=>array_values(array_unique(array_merge($enabled,$requiredEvents)))]);echo "Development webhook subscriptions updated.\n";}else echo "Development webhook is already configured.\n";
        exit;
    }
}
$endpoint=$stripe->webhookEndpoints->create(['url'=>wc_url('/stripe-webhook.php'),'api_version'=>Stripe\Stripe::getApiVersion(),'description'=>'WiteCanvas BFD development checkout (test only)','enabled_events'=>$requiredEvents]);
$config['stripe_webhook_id']=$endpoint->id;$config['stripe_webhook_secret']=$endpoint->secret;
file_put_contents(__DIR__.'/config.php',"<?php\nreturn ".var_export($config,true).";\n");chmod(__DIR__.'/config.php',0640);
echo "Test webhook registered; signing secret stored privately.\n";
