<?php
/** Shared WiteCanvas admin shell, independent of the storefront layout. */
/** Icons are referenced by the existing icons table ID. */
function wc_cms_icon(int $id): string {
    global $conn;
    static $icons;
    if ($icons === null) {
        $icons = wc_cart_query($conn, 'SELECT id, code FROM icons')->fetchAll(PDO::FETCH_KEY_PAIR);
    }
    $code = $icons[$id] ?? 'far fa-list-alt';
    if (!is_string($code) || !preg_match('/^(?:fa|fas|far|fab) fa-[a-z0-9-]+$/D', $code)) {
        $code = 'far fa-list-alt';
    }
    return '<i class="'.wc_e($code).' cms-icon" aria-hidden="true"></i>';
}
function wc_cms_menu_group(string $label, int $iconId, array $items, bool $open = false): void {
    echo '<details name="cms-navigation" class="cms-menu-group"'.($open ? ' open' : '').'><summary class="cms-nav-link" title="'.wc_e($label).'">'.wc_cms_icon($iconId).'<span>'.wc_e($label).'</span><i class="fas fa-angle-right cms-menu-chevron" aria-hidden="true"></i></summary><div class="cms-submenu">';
    foreach ($items as $item) {
        $itemIcon = wc_cms_icon((int)($item['icon'] ?? 3));
        $itemLabel = wc_e($item['label']);
        if (empty($item['url'])) {
            echo '<span class="cms-nav-link cms-nav-pending" aria-disabled="true" aria-label="'.$itemLabel.' (To Follow)" title="'.$itemLabel.' (To Follow)">'.$itemIcon.'<span>'.wc_e($item['label']).'</span><small>To Follow</small></span>';
        } else {
            $active = !empty($item['active']);
            echo '<a class="cms-nav-link'.($active ? ' active' : '').'" href="'.wc_e($item['url']).'" title="'.$itemLabel.'"'.($active ? ' aria-current="page"' : '').'>'.$itemIcon.'<span>'.wc_e($item['label']).'</span></a>';
        }
    }
    echo '</div></details>';
}
function wc_cms_start(string $title, bool $authenticated, ?string $headingDetail = null): void {
    global $conn;
    $GLOBALS['wc_cms_layout'] = true;
    $user = $authenticated ? wc_admin_user($conn) : null;
    $path = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $refundView = in_array($path, ['refund.php','refund-order.php'], true) || ($path==='orders.php'&&($_GET['view'] ?? '') === 'refunds');
    $orderPage = in_array($path,['orders.php','basket-activity.php','order.php','delivery-notes.php','resend-receipt.php','refund.php','refund-order.php'],true);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'.wc_search_meta().'<title>'.wc_e($title).' | wITeCanvas</title><link rel="stylesheet" href="/assets/vendor/bootstrap/5.3.9/bootstrap.min.css"><link rel="stylesheet" href="/css/commerce.css"><link rel="stylesheet" href="/assets/vendor/fontawesome/5.0.13/css/all.css"><link rel="stylesheet" href="/css/wccms.css?v=20261204-2"><script src="/js/postcode-format.js?v=1" defer></script></head><body class="cms-page"><a class="visually-hidden-focusable cms-skip" href="#cms-main">Skip to content</a>';
    require_once dirname(__DIR__, 2) . '/web/includes/development-banner.php';
    echo '<header class="cms-topbar"><div class="cms-topbar-brand"><button class="cms-menu-toggle" id="cms-navigation-toggle" type="button" aria-controls="cms-sidebar" aria-expanded="true" aria-label="Collapse navigation" title="Toggle navigation"><i class="fas fa-bars" aria-hidden="true"></i></button><a class="cms-wordmark" href="/wccms/"><img class="cms-mark" src="/filestore/images/logos/wite-canvas-logo-sq-no-tag.webp" width="34" height="34" alt="">'.wc_brand_html().'</a><span class="cms-site-name">Flowers by Reids</span></div><div class="cms-account"><span class="cms-test-badge">Test mode</span>';
    if ($user) {
        echo '<div class="cms-user"><span class="cms-user-email">'.wc_e($user['email']).'</span><span class="cms-role">'.wc_e(ucfirst($user['role_code'])).'</span></div><form method="post" action="/wccms/logout.php">';
        wc_form_token('admin');
        echo '<button class="btn btn-sm cms-signout">Sign Out</button></form>';
    } else {
        echo '<span class="cms-guest">Not signed in</span><a class="btn btn-sm cms-signout" href="/wccms/login.php">Sign In</a>';
    }
    echo '</div></header><aside class="cms-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="cms-sidebar" aria-labelledby="cms-nav-title"><div class="offcanvas-header"><h2 class="offcanvas-title h6" id="cms-nav-title">Navigation</h2><button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" data-bs-target="#cms-sidebar" aria-label="Close navigation"></button></div><div class="cms-sidebar-body"><div class="cms-sidebar-caption">Workspace</div><div class="cms-workspace-name">Flowers by Reids</div><nav aria-label="CMS navigation">';
    if($user){
        $dashboardActive=$path==='index.php';
        echo '<a class="cms-nav-link'.($dashboardActive?' active':'').'" href="/wccms/" title="Admin Home — Dashboard" aria-label="Admin Home — Dashboard"'.($dashboardActive?' aria-current="page"':'').'>'.wc_cms_icon(14).'<span>Admin Home</span></a>';
    }
    if ($user && wc_admin_can($conn,(int)$user['id'],'orders.view')) {
        echo '<div class="cms-nav-section">Manage</div>';
        $orderItems = [['icon' => 3, 'label' => 'Order Management', 'url' => '/wccms/orders.php', 'active' => $orderPage&&!$refundView&&!in_array($path,['delivery-notes.php','basket-activity.php'],true)&&($_GET['view']??'')!=='delivery_notes']];
        $orderItems[]=['icon'=>3,'label'=>'Basket Activity','url'=>'/wccms/basket-activity.php','active'=>$path==='basket-activity.php'];
        $orderItems[]=['icon'=>3,'label'=>'Print Delivery Notes','url'=>'/wccms/orders.php?view=delivery_notes','active'=>$path==='delivery-notes.php'||($path==='orders.php'&&($_GET['view']??'')==='delivery_notes')];
        if (wc_admin_can($conn, (int)$user['id'], 'orders.refund')) {
            $orderItems[] = ['icon' => 11, 'label' => 'Refunds', 'url' => '/wccms/orders.php?view=refunds', 'active' => $refundView];
        }
        wc_cms_menu_group('Orders', 39, $orderItems, $orderPage);
        wc_cms_menu_group('General Content', 27, [
            ['icon' => 23, 'label' => 'Pages'],
            ['icon' => 27, 'label' => 'Page Content'],
            ['icon' => 2, 'label' => 'Page Banners'],
        ]);
    } elseif(!$user) {
        echo '<div class="cms-nav-section">Access</div><a class="cms-nav-link active" aria-current="page" title="Sign In" href="/wccms/login.php">'.wc_cms_icon(16).'<span>Sign In</span></a>';
    }
    if($user&&wc_admin_can($conn,(int)$user['id'],'products.manage')){
        $productPages=['products.php','product.php','media.php'];
        wc_cms_menu_group('Products',35,[
            ['icon'=>35,'label'=>'Manage Products','url'=>'/wccms/products.php','active'=>$path==='products.php'||($path==='product.php'&&isset($_GET['id']))],
            ['icon'=>20,'label'=>'Add Product','url'=>'/wccms/product.php','active'=>$path==='product.php'&&!isset($_GET['id'])],
            ['icon'=>2,'label'=>'Image Library','url'=>'/wccms/media.php','active'=>$path==='media.php'],
        ],in_array($path,$productPages,true));
    }
    if($user&&wc_admin_can($conn,(int)$user['id'],'financial.view')){
        $financialIcon=(int)wc_cart_query($conn,'SELECT id FROM icons WHERE code=?',['fas fa-money-bill-alt'])->fetchColumn();
        $stripeIcon=(int)wc_cart_query($conn,'SELECT id FROM icons WHERE code=?',['fab fa-stripe'])->fetchColumn();
        wc_cms_menu_group('Financial',$financialIcon,[['icon'=>$stripeIcon,'label'=>'Stripe','url'=>'/wccms/financial-stripe.php','active'=>$path==='financial-stripe.php']],$path==='financial-stripe.php');
    }
    $settingsItems=[];
    if($user&&wc_admin_can($conn,(int)$user['id'],'settings.manage'))$settingsItems[]=['icon'=>16,'label'=>'General','url'=>'/wccms/settings-general.php','active'=>$path==='settings-general.php'];
    if($user&&wc_admin_can($conn,(int)$user['id'],'settings.manage'))$settingsItems[]=['icon'=>39,'label'=>'Delivery','url'=>'/wccms/settings-delivery.php','active'=>$path==='settings-delivery.php'];
    if($user&&wc_admin_can($conn,(int)$user['id'],'products.manage'))$settingsItems[]=['icon'=>16,'label'=>'Image Profiles','url'=>'/wccms/image-profiles.php','active'=>$path==='image-profiles.php'];
    if($settingsItems)wc_cms_menu_group('Settings',16,$settingsItems,in_array($path,['settings-general.php','settings-delivery.php','image-profiles.php'],true));
    if($user&&wc_admin_can($conn,(int)$user['id'],'settings.manage')){
        wc_cms_menu_group('Logs',3,[
            ['icon'=>3,'label'=>'Action Log','url'=>'/wccms/action-log.php','active'=>$path==='action-log.php'],
            ['icon'=>12,'label'=>'Email Log','url'=>'/wccms/email-log.php','active'=>$path==='email-log.php'],
        ],in_array($path,['action-log.php','email-log.php'],true));
    }
    echo '<div class="cms-nav-section">Website</div><a class="cms-nav-link" href="'.wc_e(wc_url('/flowers-by-reids')).'" target="_blank" rel="noopener" title="View Website">'.wc_cms_icon(14).'<span>View Website</span><span class="cms-external" aria-hidden="true">↗</span></a></nav><div class="cms-sidebar-footer">'.($user ? '<div class="cms-mobile-user d-lg-none">'.wc_e($user['email']).'<br><span>'.wc_e(ucfirst($user['role_code'])).'</span></div>' : '').wc_brand_html().'<br><span>Development workspace</span></div></div></aside><div class="cms-workspace"><main class="cms-main" id="cms-main" tabindex="-1"><div class="cms-page-heading"><div><div class="cms-breadcrumb">'.wc_brand_html().' / '.($user?'Commerce':'Account').'</div><h1'.($headingDetail!==null&&trim($headingDetail)!==''?' class="cms-heading-with-detail"':'').'>'.($headingDetail!==null&&trim($headingDetail)!==''?'<span class="cms-heading-label">'.wc_brand_text_html(wc_e($title)).'</span><span class="cms-heading-detail">'.wc_e($headingDetail).'</span>':wc_brand_text_html(wc_e($title))).'</h1></div></div>';
    if (isset($_SESSION['wc_flash'])) {
        [$message,$type]=$_SESSION['wc_flash'];unset($_SESSION['wc_flash']);
        echo '<div class="alert alert-'.wc_e(in_array($type,['danger','success','info'],true)?$type:'info').'" role="status">'.wc_e($message).'</div>';
    }
}
function wc_cms_end(): void {
    echo '</main><footer class="cms-footer"><span>Flowers by Reids</span><span>'.wc_brand_html().'</span></footer></div><script src="/assets/vendor/bootstrap/5.3.9/bootstrap.bundle.min.js"></script><script src="/js/wccms.js?v=20261204-1"></script></body></html>';
}
