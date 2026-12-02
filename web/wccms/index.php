<?php
require_once dirname(__DIR__,2).'/private/commerce/bootstrap.php';
$admin=wc_admin_user($conn);
if(!$admin)wc_redirect('/wccms/login.php');
// Preserve existing refund bookmarks while the CMS root becomes the dashboard.
if(($_GET['view']??'')==='refunds')wc_redirect('/wccms/orders.php?'.http_build_query($_GET));
wc_page_start('Dashboard',true);
?>
<section class="card"><div class="card-body p-4">
<h2 class="h5">Welcome to Your Dashboard</h2>
<p class="text-muted mb-0">Dashboard content will be added here.</p>
</div></section>
<?php wc_page_end(); ?>
