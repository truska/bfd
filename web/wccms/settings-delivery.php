<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
$admin=wc_admin_require($conn,'settings.manage');
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    wc_csrf_check('admin');
    try{
        if (($_POST['action'] ?? '') === 'checkout_pause') {
            $paused=($_POST['checkout_paused']??'')==='1';
            $siteKey=wc_delivery_config()['site_key'];
            $poundTest=($_POST['admin_pound_test']??'')==='1';
            $conn->beginTransaction();$before=wc_checkout_paused($conn);$beforeTest=wc_checkout_test_payment_enabled($conn);
            wc_cart_query($conn,"INSERT INTO wc_settings (site_key,name,value_json,updated_by) VALUES (?,'checkout.paused',?,?) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by)",[$siteKey,wc_json($paused),$admin['id']]);
            wc_cart_query($conn,"INSERT INTO wc_settings (site_key,name,value_json,updated_by) VALUES (?,'checkout.admin_pound_test',?,?) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by)",[$siteKey,wc_json($poundTest),$admin['id']]);
            wc_audit($conn,(int)$admin['id'],'settings.checkout_admin_pound_test','settings',$siteKey,['before'=>$beforeTest,'after'=>$poundTest]);
            wc_audit($conn,(int)$admin['id'],'settings.checkout_pause','settings',$siteKey,['before'=>$before,'after'=>$paused]);
            $conn->commit();wc_flash($paused?'Customer checkout paused. Admins can continue from the notice.':'Customer checkout is open.','success');wc_redirect('/wccms/settings-delivery.php');
        }
        if (($_POST['action'] ?? '') === 'postcodes') {
            $input = $_POST['postcodes'] ?? null;
            if (!is_string($input)) throw new InvalidArgumentException('Enter the eligible postcode areas.');
            $codes = wc_delivery_parse_postcodes($input);
            $conn->beginTransaction();
            // Serialize list replacements so simultaneous edits cannot merge two lists.
            wc_cart_query($conn, 'SELECT postcode FROM postcode FOR UPDATE')->fetchAll();
            $before = wc_delivery_postcodes($conn);
            wc_cart_query($conn, "UPDATE postcode SET showonweb = 'No'");
            foreach ($codes as $position => $code) {
                wc_cart_query($conn, "INSERT INTO postcode (postcode,area,sort,showonweb) VALUES (?,'',?,'Yes') ON DUPLICATE KEY UPDATE sort=VALUES(sort),showonweb='Yes'", [$code,$position+1]);
            }
            wc_audit($conn,(int)$admin['id'],'settings.delivery_postcodes','settings',wc_delivery_config()['site_key'],['before'=>$before,'after'=>$codes]);
            $conn->commit();
            wc_flash('Eligible delivery postcodes saved.','success');
            wc_redirect('/wccms/settings-delivery.php');
        }
        $value=$_POST['delivery_fee']??null;
        if(!is_string($value)||!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',trim($value)))throw new InvalidArgumentException('Enter a fee between £0.00 and £999.99.');
        $fee=wc_cart_money(trim($value));$dbKey=wc_delivery_config()['site_key'];
        $conn->beginTransaction();$before=wc_delivery_fee($conn);
        wc_cart_query($conn,"INSERT INTO wc_settings (site_key,name,value_json,updated_by) VALUES (?,'delivery.fixed_fee_pence',?,?) ON DUPLICATE KEY UPDATE value_json=VALUES(value_json),updated_by=VALUES(updated_by)",[$dbKey,wc_json($fee),$admin['id']]);
        wc_audit($conn,(int)$admin['id'],'settings.delivery_fee','settings',$dbKey,['before_pence'=>$before,'after_pence'=>$fee]);$conn->commit();wc_flash('Delivery fee saved.','success');wc_redirect('/wccms/settings-delivery.php');
    }catch(InvalidArgumentException $error){wc_flash($error->getMessage(),'danger');}
    catch(Throwable $error){if($conn->inTransaction())$conn->rollBack();error_log('Delivery settings update failed ('.get_class($error).').');wc_flash('The delivery settings could not be saved. Please try again.','danger');}
}
wc_page_start('Delivery Settings',true);
?>
<section class="card mb-4" style="max-width:700px"><div class="card-body p-4"><h2 class="h5">Customer Checkout</h2><p>When paused, everyone sees the payment upgrade notice. Signed-in admins can choose to continue for testing. Customers can still shop and fill their basket.</p><form method="post"><?php wc_form_token('admin'); ?><input type="hidden" name="action" value="checkout_pause"><div class="form-check mb-3"><input class="form-check-input" id="checkout-paused" name="checkout_paused" type="checkbox" value="1" <?=wc_checkout_paused($conn)?'checked':''?>><label class="form-check-label" for="checkout-paused">Pause Customer Checkout</label></div><div class="form-check mb-3"><input class="form-check-input" id="admin-pound-test" name="admin_pound_test" type="checkbox" value="1" <?=wc_checkout_test_payment_enabled($conn)?'checked':''?>><label class="form-check-label" for="admin-pound-test">£1 Admin Test Payments</label><p class="small text-muted">Only while customer checkout is paused and an admin uses Continue to Checkout. Original basket prices are retained; the complete test payment, including delivery, is £1. Switch off to test full amounts.</p></div><button class="btn btn-primary" type="submit">Save Checkout Status</button></form></div></section>
<section class="card" style="max-width:700px"><div class="card-body p-4"><h2 class="h5">Delivery Fee</h2><p>The fixed fee is charged once for each property and delivery date. Multiple items going together share one fee. A different property or date attracts another fee. Collection is free.</p><form method="post"><?php wc_form_token('admin'); ?><label class="form-label" for="delivery-fee">Fee per Delivery (£)</label><input class="form-control mb-3" style="max-width:200px" id="delivery-fee" name="delivery_fee" type="number" min="0" max="999.99" step="0.01" required value="<?=wc_cart_decimal(wc_delivery_fee($conn))?>"><button type="submit" class="btn btn-primary">Save Delivery Fee</button></form><p class="small text-muted mt-3 mb-0">Saved orders retain their original delivery charges.</p></div></section>
<section class="card mt-4" style="max-width:700px"><div class="card-body p-4">
<h2 class="h5">Eligible Delivery Postcodes</h2>
<p>This list controls delivery eligibility and the areas shown beneath the postcode field on the buy page and in the basket. Changes apply to new address checks; saved orders keep their delivery details.</p>
<form method="post"><?php wc_form_token('admin'); ?><input type="hidden" name="action" value="postcodes">
<label class="form-label" for="eligible-postcodes">Postcode Areas</label>
<textarea class="form-control mb-2" id="eligible-postcodes" name="postcodes" rows="8" maxlength="4000" required aria-describedby="postcode-help"><?=wc_e(($_SERVER['REQUEST_METHOD']??'GET')==='POST' && ($_POST['action']??'')==='postcodes' && is_string($_POST['postcodes']??null) ? $_POST['postcodes'] : implode("\n",wc_delivery_postcodes($conn)))?></textarea>
<p class="small text-muted" id="postcode-help">Enter one area per line, for example BT1 or BT36. Commas are also accepted. Enter each area individually, without ranges or full postcodes.</p>
<button type="submit" class="btn btn-primary">Save Delivery Postcodes</button>
</form></div></section>
<?php wc_page_end(); ?>
