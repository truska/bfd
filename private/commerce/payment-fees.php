<?php
function wc_store_payment_fee(PDO $db,array $payment,array $balance): bool {
    if(!is_string($balance['id']??null)||!str_starts_with($balance['id'],'txn_')||!is_int($balance['fee']??null)||($balance['currency']??'')!==$payment['currency']||($balance['amount']??null)!==(int)$payment['amount_pence'])throw new RuntimeException('Stripe fee does not match the recorded payment.');
    wc_cart_query($db,'UPDATE wc_payments SET stripe_fee_pence=?,stripe_balance_transaction=? WHERE id=?',[$balance['fee'],$balance['id'],$payment['id']]);return true;
}
function wc_sync_payment_fee(PDO $db,int $id): bool {
    $p=wc_cart_query($db,"SELECT * FROM wc_payments WHERE id=? AND status='paid'",[$id])->fetch(PDO::FETCH_ASSOC);
    if(!$p||!is_string($p['stripe_payment_intent'])||!str_starts_with($p['stripe_payment_intent'],'pi_'))return false;
    $intent=wc_stripe()->paymentIntents->retrieve($p['stripe_payment_intent'],['expand'=>['latest_charge.balance_transaction']]);
    if($intent->livemode||(string)$intent->id!==$p['stripe_payment_intent'])throw new RuntimeException('Unexpected Stripe payment.');
    $balance=$intent->latest_charge->balance_transaction??null;
    return $balance instanceof \Stripe\BalanceTransaction?wc_store_payment_fee($db,$p,$balance->toArray()):false;
}
