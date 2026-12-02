<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__,2).'/private/storefront-policy.php';
foreach (['content-cart.php','content-cart-v2.php','content-receipt.php','order-process.php','paymentprocess.php','admin-images.php','sitemap-generator.php','user-login.php','user-reset-password.php','../private/database.php','../includes/content-contact.php','footer-debug.php'] as $name) {
    foreach (['page','content','unknown'] as $scope) {
        if (wc_storefront_template($name,$scope) !== null) throw new RuntimeException('Unsafe template accepted: '.$name);
    }
}
foreach ([null,[],123,''] as $name) if (wc_storefront_template($name,'content') !== null) throw new RuntimeException('Invalid template accepted');
foreach (['page-content.php','page-product.php','contacthandler.php'] as $name) if (wc_storefront_template($name,'page') === null) throw new RuntimeException('Current page blocked');
foreach (['content-contact.php','content-product-grid.php','content-quick-buys.php','content-text-top-ocassions.php'] as $name) if (wc_storefront_template($name,'content') === null) throw new RuntimeException('Current content blocked');
foreach (['images1','sitemap-generator','change-password','change-email','updatemailchimp','PROCESS','Your-Order-View'] as $route) if (!wc_storefront_retired_route($route)) throw new RuntimeException('Legacy route accepted');
foreach (['flowers-by-reids','product','florists-choice','contact-flowers-by-reids'] as $route) if (wc_storefront_retired_route($route)) throw new RuntimeException('Current route retired');
echo "PASS template scope allowlists, traversal/type rejection and legacy route retirement.\n";
