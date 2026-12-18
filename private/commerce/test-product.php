<?php
/** Product 44 stays unpublished; the grant is bound to a live CMS session. */
function wc_test_product_access(PDO $db): bool {
    $g=$_SESSION['wc_test_product_access']??null;
    if(!is_array($g)||($g['expires']??0)<=time())return false;
    $row=wc_cart_query($db,'SELECT s.data FROM wc_admin_sessions s INNER JOIN wc_admin_users u ON u.id=? AND u.active=1 AND u.session_version=? WHERE s.id=? AND s.expires_at>UTC_TIMESTAMP()',[$g['admin_id'],$g['version'],$g['cms_session']])->fetch(PDO::FETCH_ASSOC);
    if(!$row||!wc_admin_can($db,(int)$g['admin_id'],'settings.manage'))return false;
    // Decode using the configured PHP session serializer, restoring storefront state.
    $store=$_SESSION;
    try {
        $_SESSION=[];
        if(!session_decode($row['data']))return false;
        $cms=$_SESSION;
    } finally { $_SESSION=$store; }
    return (int)($cms['wc_admin_id']??0)===(int)$g['admin_id']
        && (int)($cms['wc_admin_auth_version']??-1)===(int)$g['version']
        && time()-(int)($cms['wc_admin_last_active']??0)<28800
        && time()-(int)($cms['wc_admin_signed_in']??0)<43200;
}
function wc_test_product_require(PDO $db): void {
    if(!wc_test_product_access($db))throw new InvalidArgumentException('Please use Test Product from an active CMS administrator session.');
}
