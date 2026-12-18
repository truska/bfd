<?php
require_once __DIR__ . "/cms-view.php";
function wc_page_start(string $title,bool $admin=false,?string $headingDetail=null): void {
    header('Cache-Control: no-store');header('Referrer-Policy: no-referrer');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');
    $stripePage = basename($_SERVER['SCRIPT_NAME'] ?? '') === 'checkout.php';
    $policy = "default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'";
    if ($stripePage) {
        $policy .= " https://js.stripe.com https://*.js.stripe.com; connect-src 'self' https://api.stripe.com https://checkout.stripe.com; frame-src https://js.stripe.com https://*.js.stripe.com https://hooks.stripe.com https://checkout.stripe.com; img-src 'self' data: https://*.stripe.com";
    } else { $policy .= "; img-src 'self' data:"; }
    header("Content-Security-Policy: ".$policy."; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
    if (str_starts_with($_SERVER['SCRIPT_NAME'] ?? '', '/wccms/')) { wc_cms_start($title, $admin, $headingDetail); return; }
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'.wc_search_meta().'<title>'.wc_e($title).' | Flowers by Reids</title><link rel="stylesheet" href="/assets/vendor/bootstrap/5.3.9/bootstrap.min.css"><link rel="stylesheet" href="/css/commerce.css"><script src="/js/postcode-format.js?v=1" defer></script></head><body>';
    require_once dirname(__DIR__, 2) . '/web/includes/development-banner.php';
    echo '<header class="border-bottom bg-white"><div class="container py-3 d-flex justify-content-between align-items-center"><a class="brand" href="'.wc_e(wc_url('/flowers-by-reids')).'">Flowers <span>by Reids</span></a><nav class="d-flex gap-3">';
    if($admin){echo '<a href="/wccms/orders.php">Orders</a><form method="post" action="/wccms/logout.php"><input type="hidden" name="csrf_token" value="'.wc_e(wc_csrf_token('admin')).'"><button class="btn btn-link p-0">Sign out</button></form>';}
    else{echo '<a href="'.wc_e(wc_url('/flowers-by-reids')).'">Continue shopping</a><a href="/cart">Basket</a>';}
    echo '</nav></div></header><main class="container py-4"><div class="alert alert-warning small">Test environment — no real payments.</div><div class="d-flex justify-content-between align-items-center gap-3 mb-4"><h1 class="h2 mb-0">'.wc_e($title).'</h1>'.(!empty($GLOBALS['wc_receipt_print'])?'<button type="button" class="btn btn-outline-secondary receipt-print-button" data-print-receipt>Print</button>':'').'</div>';
    if(isset($_SESSION['wc_flash'])){[$message,$type]=$_SESSION['wc_flash'];unset($_SESSION['wc_flash']);echo '<div class="alert alert-'.wc_e(in_array($type,['danger','success','info'],true)?$type:'info').'" role="status">'.wc_e($message).'</div>';}
}
function wc_page_end(): void {if (!empty($GLOBALS['wc_cms_layout'])) { wc_cms_end(); return; } echo '<script src="/js/basket-activity.js?v=1" defer></script></main><footer class="container py-4 border-top small">Flowers by Reids · '.wc_brand_html().'</footer><script src="/assets/vendor/bootstrap/5.3.9/bootstrap.bundle.min.js"></script></body></html>';}
function wc_form_token(string $scope='store'): void {echo '<input type="hidden" name="csrf_token" value="'.wc_e(wc_csrf_token($scope)).'">';}

/** Address snapshots are displayed separately; never infer old billing from a recipient. */
function wc_order_address_blocks(array $details): void {
    echo '<div class="row g-3 mt-1">';
    foreach((isset($details['deliveries'])?['billing'=>'Billing Address']:['billing'=>'Billing Address','delivery'=>'Delivery Address']) as $kind=>$label){
        echo '<div class="col-sm-6"><h3 class="h6">'.$label.'</h3><address class="small mb-0">';
        if($kind==='billing'){
            $lines=isset($details['billing_country'])?[$details['name']??'',$details['billing_address1']??'',$details['billing_address2']??'',$details['billing_town']??'',$details['billing_state']??'',$details['billing_postcode']??'',$details['billing_country']]:['Not recorded for this order.'];
        }elseif(($details['method']??'')==='collection'){$lines=['Collection'];}
        else{$lines=[$details['recipient_name']??($details['name']??''),$details['address1']??'',$details['address2']??'',$details['town']??'',$details['postcode']??'','United Kingdom'];}
        echo implode('<br>',array_map('wc_e',array_values(array_filter($lines,static fn($line)=>$line!==''))));
        echo '</address></div>';
    }
    echo '</div>';
    if(isset($details['deliveries']))wc_render_delivery_groups($details['deliveries']);
}

function wc_render_delivery_groups(array $groups): void {
    echo '<div class="mt-3">';
    foreach($groups as $index=>$group){
        echo '<section class="border rounded p-3 mb-3"><h3 class="h6">'.($group['method']==='delivery'?'Delivery':'Collection').' '.($index+1).' · '.wc_e(wc_local_date($group['date'],false)).'<span class="float-end">£'.wc_cart_decimal((int)$group['shipping_pence']).'</span></h3>';
        if($group['address'])echo '<p class="small mb-2">'.wc_e(implode(', ',$group['recipients'])).'<br>'.wc_e(wc_address_label($group['address'])).'</p>';
        foreach($group['items'] as $item){echo '<p class="small mb-1">'.wc_e($item['product_name']).' × '.(int)$item['quantity'].'</p>';if(($item['instructions']??'')!=='')echo '<p class="small mb-2"><strong>Item Instructions'.(!empty($item['recipient_name'])?' — '.wc_e($item['recipient_name']):'').'</strong><br>'.nl2br(wc_e($item['instructions'])).'</p>';}
        if($group['instructions']!=='')echo '<p class="small mt-2 mb-0"><strong>Shared Delivery Notes</strong><br>'.nl2br(wc_e($group['instructions'])).'</p>';
        echo '</section>';
    }
    echo '</div>';
}
function wc_order_postcodes(array $details): string {
    if(!isset($details['deliveries']))return $details['postcode']??'';
    return implode(', ',array_unique(array_filter(array_map(static fn($group)=>$group['address']['postcode']??'',$details['deliveries']))));
}
