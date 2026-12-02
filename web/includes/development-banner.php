<?php
// This server's private configuration controls the notice; never trust a request hostname.
$bannerSite = require dirname(__DIR__, 2).'/private/site.php';
if (($bannerSite['environment'] ?? '') !== 'development') return;
unset($bannerSite);
?>
<style>
.development-site-banner{position:fixed;top:0;left:0;right:0;height:32px;z-index:2147483647;display:flex;align-items:center;justify-content:center;background:#d00000;color:#fff;font:700 14px/1 Arial,sans-serif;letter-spacing:1px;text-align:center;box-sizing:border-box}
.development-site-spacer{height:32px;flex-shrink:0}
.cms-page .cms-topbar{top:32px}
.cms-page .cms-sidebar.offcanvas-lg{top:calc(var(--cms-bar-height) + 32px)}
.cms-page .cms-skip{top:36px}
#head-nav.navbar-fixed-top{top:32px}
@media print{.development-site-banner{position:static}.development-site-spacer{display:none}}
</style>
<div class="development-site-banner">DEVELOPMENT SITE</div>
<div class="development-site-spacer" aria-hidden="true"></div>
