<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
$admin=wc_admin_require($conn,'settings.manage');
$site=require dirname(__DIR__,2).'/private/site.php';
if(($_SERVER['REQUEST_METHOD']??'GET')==='POST'){
    wc_csrf_check('admin');
    try{
        $value=$_POST['allow_indexing']??'0';
        if(!is_string($value)||!in_array($value,['0','1'],true))throw new InvalidArgumentException('Choose a valid indexing setting.');
        wc_search_save($conn,(int)$admin['id'],$value==='1',$site,$_SERVER);
        wc_flash('Search indexing setting saved.','success');wc_redirect('/wccms/settings-general.php');
    }catch(InvalidArgumentException $error){wc_flash($error->getMessage(),'danger');}
    catch(Throwable $error){error_log('Search indexing update failed ('.get_class($error).').');wc_flash('The setting could not be saved. Please try again.','danger');}
}
$allowed=wc_search_setting($conn);$production=wc_search_environment_allows($site,$_SERVER);
wc_page_start('General Settings',true);
?>
<section class="card" style="max-width:700px"><div class="card-body p-4"><h2 class="h5">Search Engine Indexing</h2>
<p>This controls indexing of public pages and products. CMS, sign-in, basket, checkout, receipts and transaction/API routes always remain excluded.</p>
<?php if(!$production): ?><p class="alert alert-info">Indexing is forced off on this environment. Enable it separately on the production website after deployment.</p><?php endif; ?>
<form method="post"><?php wc_form_token('admin'); ?><div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="allow-indexing" name="allow_indexing" value="1" <?=$allowed&&$production?'checked':''?> <?=$production?'':'disabled'?>><label class="form-check-label" for="allow-indexing">Allow Search Engine Indexing</label></div><button class="btn btn-primary" type="submit">Save General Settings</button></form>
<p class="small text-muted mt-3 mb-0">Search engines need to revisit pages to see a change. This setting controls indexing instructions, not access to the website.</p></div></section>
<?php wc_page_end(); ?>
