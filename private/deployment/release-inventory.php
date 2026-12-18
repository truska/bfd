<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Inventory only. Never stages, copies, archives or deploys files.
$root = dirname(__DIR__,2);
$files = [];
$add = static function(string $relative) use ($root,&$files): void {
    $path=$root.'/'.$relative;
    if (!is_file($path) || is_link($path)) throw new RuntimeException('Missing or symlinked release source: '.$relative);
    $files[$relative]=['sha256'=>hash_file('sha256',$path),'bytes'=>filesize($path)];
};
$tree = static function(string $relative,array $extensions) use ($root,$add): void {
    foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$relative,FilesystemIterator::SKIP_DOTS)) as $file){
        if($file->isFile() && (in_array(strtolower($file->getExtension()),$extensions,true) || in_array(strtoupper($file->getFilename()),['LICENSE','COPYING','NOTICE','VERSION'],true))) $add(substr($file->getPathname(),strlen($root)+1));
    }
};
foreach(['.htaccess','robots.txt','inside.php','address-lookup.php','cart-add.php','basket-activity.php','cart.php','checkout-session.php','checkout.php','purchase.php','stripe-webhook.php'] as $name)$add('web/'.$name);
$includes=[
 'address-picker.php','banner-large.php','banner-specials-bottom.php','banner-standard.php',
 'cart-deliveries.php','cart-delivery-item.php','checkout-buyer.php','checkout-details.php',
 'cms-basket-activity.php','cms-logs.php','cms-logs-table.php','cms-product-editor.php','contact-form.php','contacthandler.php','content-contact.php',
 'content-product-grid.php','content-quick-buys.php','content-section-grid.php','content-shop-text.php',
 'content-terms-text.php','content-text-full-width.php','content-text-top-ocassions.php',
 'controller.php','custom-css.php','development-banner.php','footer-code.php','footer.php',
 'functions.php','google.php','header-code.php','header.php','include-add-shoptext.php',
 'include-flower-buy-button.php','include-product-page-images.php','include-ssl-body-code.php',
 'include-ssl-header-code.php','include-testimonial-random.php','menu.php','menuspecials.php',
 'metadata.php','page-content.php','page-product.php','product-recommendations.php','receipt-summary.php',
 'ajaxpostcodecheck.php',
];
foreach($includes as $name)$add('web/includes/'.$name);
$tree('web/wccms',['php','ini']);
$tree('web/assets',['js','css','woff','woff2','ttf','eot','svg','png','gif','jpg','jpeg','webp','txt','md','json','map','html']);
$tree('web/css',['css','png','gif','jpg','woff','woff2','ttf','eot','svg']);
$tree('web/js',['js','gif']); // Excludes obsolete index.php combiner.
$tree('web/tests',['php','cjs']);
foreach(glob($root.'/web/*.png') as $path)$add('web/'.basename($path));
$add('web/favicon.ico');
foreach(['filestore','media'] as $dir){
 foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/web/'.$dir,FilesystemIterator::SKIP_DOTS)) as $file){
  if($file->getFilename()==='.htaccess')$add(substr($file->getPathname(),strlen($root)+1));
 }
}
foreach(['branding.php','cart.php','database-functions.php','date-time.php','dbcon.php','order-reference.php','search-indexing.php','storefront-policy.php','site.example.php'] as $name)$add('private/'.$name);
foreach(['catalogue','commerce','mail'] as $dir){
 foreach(glob($root.'/private/'.$dir.'/*.php') as $path){
  if(basename($path)!=='config.php')$add('private/'.$dir.'/'.basename($path));
 }
 foreach(glob($root.'/private/'.$dir.'/*.md') as $path)$add('private/'.$dir.'/'.basename($path));
 if(is_file($root.'/private/'.$dir.'/dependencies.json'))$add('private/'.$dir.'/dependencies.json');
}
$tree('private/commerce/vendor',['php','json','md','txt']);
$tree('private/mail/vendor',['php','json','md','txt']);
foreach(glob(__DIR__.'/*.php') as $path)$add('private/deployment/'.basename($path));
foreach(['STAGING.txt','MIGRATIONS.txt','SEARCH-INDEXING.md'] as $name)if(is_file(__DIR__.'/'.$name))$add('private/deployment/'.$name);
ksort($files);
$findings=[];
foreach($files as $relative=>$info){
 if(!preg_match('/\.(?:php|js|cjs|json|txt|md|ini)$|\.htaccess$/',$relative))continue;
 $contents=file_get_contents($root.'/'.$relative);
 // High-confidence token formats only; report filenames, never matching values.
 if(preg_match('/\b(?:[sr]k_(?:test|live)_[a-zA-Z0-9]{20,}|whsec_[a-zA-Z0-9]{20,}|AKIA[A-Z0-9]{16})\b|-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----/',$contents))$findings[]=$relative;
}
if($findings){fwrite(STDERR,"Credential-like values require review in:\n".implode("\n",$findings)."\n");exit(1);}
echo json_encode(['purpose'=>'Candidate code inventory; not a deployable release until configuration, dependencies and content are reviewed.','excluded'=>'Credentials/configuration, DB contents, uploads, backups, old CMS/vendors, retired PHP handlers and diagnostics.','files'=>$files],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;
