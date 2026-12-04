<?php
/** Build both email alternatives from immutable order snapshots. */
function wc_mail_receipt_body(array $order,array $items,string $receiptUrl): array {
    $e='wc_mail_escape';$money=static fn($v)=>'£'.number_format((int)$v/100,2,'.',',');
    $details=json_decode($order['delivery_json'],true,512,JSON_THROW_ON_ERROR);
    $paid=wc_local_date($order['paid_at']??$order['created_at']);
    $billing=isset($details['billing_country'])?array_filter([$details['billing_address1']??'',$details['billing_address2']??'',$details['billing_town']??'',$details['billing_state']??'',$details['billing_postcode']??'',$details['billing_country']]):['Not recorded for this order.'];
    $text="Payment Receipt\nOrder: ".wc_order_reference($order)."\nPaid: ".$paid."\n\nCardholder’s Details\n".$order['customer_name']."\n".$order['email']."\n".$order['phone']."\nBilling Address:\n".implode("\n",$billing)."\n\nPayment Summary\n";
    $left='<h2 style="font-size:17px;margin:0 0 12px">Cardholder’s Details</h2><p style="margin:0 0 12px">'.$e($order['customer_name']).'<br>'.$e($order['email']).'<br>'.$e($order['phone']).'</p><p style="margin:0"><strong>Billing Address</strong><br>'.implode('<br>',array_map($e,$billing)).'</p>';
    $right='<h2 style="font-size:17px;margin:0 0 12px">Payment Summary</h2><p style="font-size:13px;overflow-wrap:anywhere;margin:0 0 12px"><strong>Order:</strong> '.$e(wc_order_reference($order)).'<br><strong>Paid:</strong> '.$e($paid).'</p><table role="presentation" width="100%" cellpadding="0" cellspacing="0">';
    $totals=['Items'=>$order['subtotal_pence'],'Carriage Cost'=>$order['shipping_pence']];
    $test=$details['_admin_test_payment']??null;
    if(is_array($test)&&($test['amount_pence']??null)===100){
        $notice='Admin payment test — not a customer order. The complete payment was reduced to £1.00.';
        $text.=$notice."\n";$right.='<tr><td colspan="2"><strong>'.$e($notice).'</strong></td></tr>';
        $totals['Admin Test Adjustment']=100-(int)$test['original_total_pence'];
    }
    $totals['Total Paid']=$order['total_pence'];
    foreach($totals as $label=>$amount){$text.=$label.': '.$money($amount)."\n";$right.='<tr><td style="padding:5px 8px 5px 0">'.$e($label).'</td><td align="right" style="padding:5px 0;white-space:nowrap"><strong>'.$e($money($amount)).'</strong></td></tr>';}
    $right.='</table>';
    $columns=static fn($a,$b)=>'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="table-layout:fixed;border-collapse:collapse"><tr><td class="receipt-column" width="48%" valign="top" style="padding:16px 14px;overflow-wrap:anywhere;font-size:14px;line-height:1.5">'.$a.'</td><td class="receipt-column" width="52%" valign="top" style="padding:16px 14px;overflow-wrap:anywhere;font-size:14px;line-height:1.5">'.$b.'</td></tr></table>';
    $html='<p>Thank you, '.$e($order['customer_name']).'. Your payment has been received.</p><div style="border:1px solid #e6dfe3;border-radius:6px">'.$columns($left,$right).'</div>';
    $groups=$details['deliveries']??[['key'=>'legacy','method'=>$details['method']??'delivery','date'=>$items[0]['delivery_date']??null,'address'=>($details['method']??'delivery')==='collection'?null:['address1'=>$details['address1']??'','address2'=>$details['address2']??'','town'=>$details['town']??'','postcode'=>$details['postcode']??''],'recipients'=>[$details['recipient_name']??$order['customer_name']],'instructions'=>'','shipping_pence'=>$order['shipping_pence']]];
    foreach($groups as $index=>$group){
        $heading=($group['method']==='delivery'?'Delivery':'Collection').' '.($index+1).($group['date']?' — '.wc_local_date($group['date'],false):'');
        $destination=$group['address']?implode(', ',$group['recipients'])."\n".wc_address_label($group['address']):'Collection';
        $text.="\n".$heading."\n".$destination."\n";
        $left='<p style="margin:0 0 14px"><strong>'.($group['address']?'Recipient &amp; Address':'Collection').'</strong><br>'.nl2br($e($destination)).'</p>';
        $deliveryBody=$columns($left,'');$productCount=0;
        foreach($items as $item){
            $snapshot=json_decode($item['delivery_json']??'null',true);
            if(isset($details['deliveries'])&&($snapshot['key']??'')!==$group['key'])continue;
            $left='';$right='';
            $attributes=json_decode($item['attributes_json'],true)??[];
            $line=$item['product_name'].' × '.$item['quantity'];
            $text.=$line.' — '.$money((int)$item['unit_pence']*(int)$item['quantity'])."\n";
            $right.='<div style="padding:0 0 14px"><strong>'.$e($line).'</strong><br><span>'.$e($money((int)$item['unit_pence']*(int)$item['quantity'])).' · '.$e($money($item['unit_pence'])).' each</span><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;margin-top:8px">';
            foreach($attributes as $attribute){
                $name=$attribute['name']==='TeddyBear'?'Teddy Bear':$attribute['name'];
                $text.='  '.$name.': '.$attribute['value']."\n";
                $right.='<tr><td valign="top" style="padding:3px 8px 3px 0"><strong>'.$e($name).'</strong></td><td valign="top" style="padding:3px 0">'.$e($attribute['value']).'</td></tr>';
                if(($attribute['message']??'')!==''){$text.='Card Message — '.$item['product_name'].":\n".$attribute['message']."\n";$left.='<p style="margin:0 0 14px"><strong>Card Message — '.$e($item['product_name']).'</strong><br>'.nl2br($e($attribute['message'])).'</p>';}
            }
            $right.='</table></div>';
            if(!empty($snapshot['line_instructions'])){$label='Item Instructions — '.$item['product_name'].(!empty($snapshot['recipient_name'])?' ('.$snapshot['recipient_name'].')':'');$text.=$label.":\n".$snapshot['line_instructions']."\n";$left.='<p style="margin:0 0 14px"><strong>'.$e($label).'</strong><br>'.nl2br($e($snapshot['line_instructions'])).'</p>';}
            if($productCount>0)$deliveryBody.='<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="border-top:1px solid #d8cfd5;height:1px;font-size:1px;line-height:1px">&nbsp;</td></tr></table>';
            $deliveryBody.=$columns($left,$right);$productCount++;
        }
        $left='';
        if(($group['instructions']??'')!==''){$text.="Shared Delivery Notes:\n".$group['instructions']."\n";$left.='<p style="margin:0"><strong>Shared Delivery Notes</strong><br>'.nl2br($e($group['instructions'])).'</p>';}
        if($left!=='')$deliveryBody.='<div style="padding:0 14px 14px;font-size:14px;line-height:1.5">'.$left.'</div>';
        $text.='Carriage Cost: '.$money($group['shipping_pence'])."\n";
        $html.='<div style="border:1px solid #e6dfe3;border-radius:6px;margin-top:20px"><h2 style="font-size:17px;background:#f5f3f4;padding:14px;margin:0">'.$e($heading).'</h2>'.$deliveryBody.'<p align="right" style="border-top:1px solid #e6dfe3;margin:0;padding:12px 14px;font-size:14px;text-align:right"><strong>Carriage Cost: '.$e($money($group['shipping_pence'])).'</strong></p></div>';
    }
    $text.="\nView your receipt securely (no login required):\n".$receiptUrl."\nThis link is valid for one year. Keep it private; anyone with the link can view this receipt.\n";
    $html.='<p style="margin-top:24px"><a href="'.$e($receiptUrl).'" style="display:inline-block;background:#a33460;color:#fff;padding:12px 18px;border-radius:5px;text-decoration:none">View Your Receipt</a></p><p style="font-size:12px">No login required. This private link is valid for one year. Anyone with the link can view this receipt.</p>';
    return ['text'=>$text,'html'=>$html];
}
