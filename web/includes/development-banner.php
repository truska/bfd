<?php
// This server's private configuration controls the notice; never trust a request hostname.
$bannerSite = require dirname(__DIR__, 2).'/private/site.php';

$bannerAppearance = match ($bannerSite['environment'] ?? '') {
    'development' => ['DEVELOPMENT SITE', '#d00000', '#ffffff'],
    'staging' => ['STAGING SITE', '#facc15', '#1f2937'],
    default => null, // Live/production has no banner or layout offsets.
};
unset($bannerSite);
if ($bannerAppearance === null) return;
?>
<style>
.development-site-banner{position:fixed;top:0;left:0;right:0;height:32px;z-index:2147483647;display:flex;align-items:center;justify-content:center;background:<?=$bannerAppearance[1]?>;color:<?=$bannerAppearance[2]?>;font:700 14px/1 Arial,sans-serif;letter-spacing:1px;text-align:center;box-sizing:border-box}
.development-site-spacer{height:32px;flex-shrink:0}
.cms-page .cms-topbar{top:32px}
.cms-page .cms-sidebar.offcanvas-lg{top:calc(var(--cms-bar-height) + 32px)}
.cms-page .cms-skip{top:36px}
#head-nav.navbar-fixed-top{top:32px}
@media print{.development-site-banner{position:static}.development-site-spacer{display:none}}
</style>
<div class="development-site-banner"><?=$bannerAppearance[0]?></div>
<div class="development-site-spacer" aria-hidden="true"></div>
