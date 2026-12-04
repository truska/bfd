<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
// Exact non-secret emergency .htaccess supplied by the site owner.
return <<<'RULES'
# Public storefront is indexable; CMS and transaction endpoints remain private.
<IfModule mod_setenvif.c>
    SetEnvIf Request_URI "^/(wccms(?:/|$)|(?:cart|cartv2|checkout|purchase)(?:[./]|$)|(?:checkout-session|stripe-webhook|address-lookup|cart-add)\.php(?:/|$))" wc_private_robots
</IfModule>
<IfModule mod_headers.c>
    Header always set X-Robots-Tag "noindex, nofollow, noarchive, nosnippet" env=wc_private_robots
</IfModule>

RewriteEngine On
RewriteBase /

# Keep repository/editor files and executable uploads out of HTTP access.
RewriteRule (^|/)\.(?!well-known(?:/|$)) - [F,L]
RewriteRule ^(?:_workspace|tests|app)(?:/|$) - [F,L,NC]
# PHP partials are not public entry points; only the current postcode API is allowed.
RewriteRule ^includes/(?!ajaxpostcodecheck\.php$).*\.php(?:/|$) - [F,L,NC]
RewriteRule ^(?:check|truska)\.php(?:/|$) - [F,L,NC]
# Obsolete Magento asset combiner is never used by the current storefront.
RewriteRule ^js/index\.php(?:/|$) - [F,L,NC]
# Editor synchronization metadata must not be served.
RewriteRule (^|/)_notes(?:/|$) - [F,L,NC]
RewriteRule \.code-workspace$ - [F,L,NC]
RewriteRule ^(?:filestore|media)/.*\.(?:php[0-9]?|phtml|phar)(?:/|$) - [F,L,NC]

# Historical CMS remains on disk as reference; use /wccms for the new system.
RewriteRule ^(?:truskacms|stripe_v7\.39|jstiny)(?:/|$) - [F,L,NC]

# Retired purchase/account actions must not modify historical order tables.
RewriteRule ^(?:delete|deletecart|process|payment|change-password|change-email|images1|sitemap-generator|updatemailchimp)(?:/|$) - [G,L,NC]
RewriteRule ^(?:login|signup|forgot|forgot-password|reset|reset-password|activate)(?:/|$) /cart [R=302,L,NC]
RewriteRule ^includes/(?:ajaxsaveshippingv2|ajaxcheckcomp|ajaxgetcart|inc-delete-basket|inc-deletebasket|order-process|paymentprocess|include-stripepaymentv2|user-login|user-signup|user-reset-password|user-forgot-password|user-activation)\.php$ - [G,L,NC]

# Enforce the live HTTPS origin, including non-www hostname.
RewriteCond %{HTTPS} !=on [OR]
RewriteCond %{HTTP_HOST} !^belfastflowerdelivery\.com$ [NC]
RewriteRule ^ https://belfastflowerdelivery.com%{REQUEST_URI} [R=302,L,NE]

# Home and legacy index requests stay on the live domain.
# Keep redirects temporary during the DNS cutover.
RewriteRule ^(?:index\.(?:html?|php|asp)|home(?:\.html?)?)?$ https://belfastflowerdelivery.com/flowers-by-reids [R=302,L]

# New purchase system; old basket URLs stay usable.
RewriteRule ^cartv2(?:/.*)?$ https://belfastflowerdelivery.com/cart [R=302,L]
RewriteRule ^cart/?$ cart.php [L,QSA]
RewriteRule ^checkout/?$ checkout.php [L,QSA]

# Route application URLs while preserving real files and directories.
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ inside.php?url=$1 [L,QSA]
RULES;
