<?php
/** Explicit storefront dispatch policy; database layout names are not executable authority. */
function wc_storefront_template(mixed $name, string $scope): ?string
{
    $allowed = [
        'page' => ['page-content.php', 'page-product.php', 'contacthandler.php'],
        'content' => [
            'content-section-grid.php', 'content-text-full-width.php',
            'content-quick-buys.php', 'banner-specials-bottom.php',
            'content-contact.php', 'content-product-grid.php',
            'content-text-top-ocassions.php', 'content-terms-text.php',
            'content-shop-text.php',
        ],
    ];
    if (!is_string($name) || !in_array($name, $allowed[$scope] ?? [], true)) return null;
    $root = realpath(dirname(__DIR__).'/web/includes');
    $path = realpath(dirname(__DIR__).'/web/includes/'.$name);
    return $root !== false && $path !== false && dirname($path) === $root ? $path : null;
}
function wc_storefront_retired_route(string $route): bool
{
    return in_array(strtolower($route), [
        'myaccount','your-account-update','customer-order','your-order-view',
        'reciept','receipt','process','payment','delete','deletecart','logout',
        'change-password','change-email','images1','sitemap-generator',
        'updatemailchimp','subscribe to maillist',
    ], true);
}
