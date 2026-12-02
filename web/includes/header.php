<?php require_once __DIR__ . '/development-banner.php'; ?>
<?php
$headerBasketCount = 0;
$headerBasketToken = $_COOKIE['wc_basket'] ?? '';
if (is_string($headerBasketToken) && preg_match('/^[a-f0-9]{64}$/D', $headerBasketToken)) {
    $headerBasketQuery = $conn->prepare("SELECT COALESCE(SUM(i.quantity),0) FROM wc_carts c JOIN wc_cart_items i ON i.cart_id=c.id WHERE c.token_hash=? AND c.status='active' AND c.expires_at>NOW()");
    $headerBasketQuery->execute([hash('sha256',$headerBasketToken)]);
    $headerBasketCount = (int)$headerBasketQuery->fetchColumn();
}
?>
<!-- START header.php -->



<div class="header_sec">

	<div class="navSec">

		<div class="topbar">

			<div class="container">

				<div class="row">
					<div class="col-md-7 col-sm-12 order-xl-1 order-lg-1 order-md-1 order-sm-last order-0 headercontact">

						<ul style="display:inline-block;">
							<li><a href="tel:<?php echo getTel1Int($prefs) ; ?>"><b><i class="far fa-phone"></i> </b><?php echo getTel1($prefs) ; ?></a></li>


							<?php
						//	echo "<div class='d-none d-md-inline-block d-lg-inline-block d-xl-inline-block' style='width:auto;'>" ;
								echo "<li class='d-none d-md-inline-block d-lg-inline-block d-xl-inline-block'  style=''><a href='mailto:" . getEmail($prefs) ."'>&nbsp;<b><i class='far fa-envelope'></i></b> " . getEmail($prefs) . "</a></li>" ;
						//	echo "</div>" ;
						//	echo "<div class='d-md-none d-lg-none d-xl-none d-inline-block d-sm-inline-block'>" ;
								echo "<li class='d-inline-block d-xl-none d-lg-none d-md-none d-sm-inline-block d-inline-block' ><a href='mailto:" . getEmail($prefs) ."'><b><i class='fas fa-envelope'></i></b> email</a></li>" ;
						//	echo "</div>"

							?>
						</ul>

					</div>	

					<div class="col-md-5 col-sm-12 order-xl-last order-lg-last order-md-last order-sm-1 order-1 headershop">

						<ul >


							


							<li ><a href="<?php echo "$baseURL/cart";?>"> <i class='far fa-shopping-basket'></i> My Basket <span class="basket-count" aria-label="<?=$headerBasketCount?> <?=$headerBasketCount===1?'item':'items'?> in basket"><?=$headerBasketCount?></span></a></li>
								<!--<img src="images/basketicon.png" alt=""> <i class="fas fa-cart-plus"></i>-->


						</ul>

					</div>	

				</div>

			</div>

		</div>

		<div class="headerlogosec">

			<div class="container">

				<div class="row">

					<div class="col-md-4">

						<div class="site-form-group">

							<?php// include("include-" . $prefshop['prefFile'] . "-header-search.php"); ?>

						</div>

					</div>

					<div class="col-md-4 ">

						<a href="<?php echo $baseURL ;?>/flowers-by-reids" class="logoh"><img src="<?php echo $baseURL . "/filestore/images/logos/" . getLogo($prefs) ;?>" alt=""></a>

					</div>

					<div class="col-md-4" style="display:none">



						<ul style="display:none">



							<li ><a href="<?php echo "$baseURL/cart";?>"><!--<img src="images/basketicon.png" alt=""> <i class="fas fa-cart-plus"></i>--> <i class='far fa-shopping-basket'></i> My Basket <span class="basket-count" aria-label="<?=$headerBasketCount?> <?=$headerBasketCount===1?'item':'items'?> in basket"><?=$headerBasketCount?></span></a></li>



						</ul>

					</div>

				</div>

			</div>

		</div>

		<?php
			include("includes/menu.php") ;
			include("includes/menuspecials.php") ;
		?>

	</div>

</div>
<!-- END header.php -->