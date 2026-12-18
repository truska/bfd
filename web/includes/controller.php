<?php
require_once dirname(__DIR__, 2) . '/private/dbcon.php';
require_once __DIR__ . '/functions.php';
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
require_once dirname(__DIR__,2).'/private/catalogue/media.php';
require_once dirname(__DIR__,2).'/private/catalogue/recommendations.php';
require_once dirname(__DIR__,2).'/private/storefront-policy.php';
$debug = 'No';
$prefs = loadPrefs($conn);
$prefshop = loadShopPrefs($conn);
$prefmodule = loadModulePrefs($conn);
$preftext = loadShopText($conn);
$pageURL = is_string($_GET['url'] ?? null) ? rtrim($_GET['url'], '/') : '';
$pagenumber = basename($pageURL);
$segs = array_pad(explode('/', $pageURL), 3, '');
// Route retirement applies even when inside.php is called directly with ?url=.
$route=strtolower($segs[0]);
if(in_array($route,['cart','cartv2'],true))wc_redirect('/cart');
if($route==='checkout')wc_redirect('/checkout.php');
if(in_array($route,['login','signup','forgot','forgot-password','reset','reset-password','activate'],true))wc_redirect('/cart');
if(wc_storefront_retired_route($route)){http_response_code(410);exit('This legacy page is no longer available.');}

$siteConfig = require dirname(__DIR__, 2) . '/private/site.php';
$baseURL = $siteConfig['base_url'];
if ($route === 'product') {
    if((int)$segs[2]===44){
        header('Cache-Control: private, no-store');
        if(!wc_test_product_access($conn)){http_response_code(404);exit('Product not found.');}
    }
    if (!ctype_digit($segs[2]) || (int) $segs[2] < 1 || !db_fetch_assoc(db_execute($conn, "SELECT id FROM products WHERE id = ? AND (showonweb = 'Yes' OR ? = 1) AND archived_at IS NULL", [(int) $segs[2],(int)$segs[2]===44?1:0]))) {
        http_response_code(404); exit('Product not found.');
    }
}

if ($segs[0] === '') {
    $querypage = db_execute($conn, 'SELECT * FROM pages WHERE id = ?', [(int) ($prefs['prefHomePage'] ?? 1)]);
} else {
    $querypage = db_execute($conn, 'SELECT * FROM pages WHERE slug = ?', [$segs[0]]);
}
$rowpage = db_fetch_assoc($querypage);
if (!$rowpage) {
    http_response_code(404);
    exit('Page not found.');
}
$slugID = $rowpage['id'];
if((int)$slugID===44&&(!ctype_digit($segs[2])||strlen($segs[2])>9)){http_response_code(404);exit('Section not found.');}

$querybannerpage = db_execute($conn,
    "SELECT * FROM banner WHERE page = ? AND position = 'Top' AND showonweb = 'Yes' ORDER BY sort LIMIT 1",
    [$slugID]);
$rowbannerpage = db_fetch_assoc($querybannerpage);
$pagetopbannerbg = $rowbannerpage['image'] ?? '';
$queryLayout = db_execute($conn, 'SELECT * FROM layout WHERE id = ?', [$rowpage['layout']]);
$rowLayout = db_fetch_assoc($queryLayout);
$pageLayout = $rowLayout['url'] ?? '';
if (wc_storefront_template($pageLayout, 'page') === null) {
    http_response_code(410); exit('This legacy page is no longer available.');
}
$queryBanner = db_execute($conn, 'SELECT * FROM layout WHERE id = ?', [$rowpage['bannerlayout']]);
$rowBanner = db_fetch_assoc($queryBanner);
$bannerLayout = $rowBanner['url'] ?? '';
// Only a validated public template may opt into the public indexing policy.
$GLOBALS['wc_search_public_page']=true;
$pageBackground = $rowpage['imagebg'] ?: 'bgdefault.jpg';
$homePage = (int) ($prefs['prefHomePage'] ?? 0) === (int) $slugID ? 'Yes' : 'No';
$queryHomePage = db_execute($conn, 'SELECT * FROM pages WHERE id = ?', [(int) ($prefs['prefHomePage'] ?? 1)]);
$rowHomePage = db_fetch_assoc($queryHomePage);
$homePageURL = $rowHomePage['slug'] ?? '';
$Curr = $prefshop['prefCurSym1'] ?? '';
$Currency = $prefshop['prefCurrency'] ?? '';
