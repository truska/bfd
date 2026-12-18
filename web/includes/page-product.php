<!-- START page-product.php -->
<!-- to move to cess file -->
<style>
	.components select {
		font-size:12px;
	}
	.thumbnails {
		padding-top:50px;
	}
</style>
<?php

//prefix



//end prefix
	// GET PRODUCT
		$selectproduct = "SELECT * FROM products WHERE id = ? AND (showonweb = 'Yes' OR ? = 1) AND archived_at IS NULL";
	//	$selectproduct = "SELECT `id` FROM `products` WHERE `id` = '" . $segs[2] . "' AND `showonweb` = 'Yes' AND archived_at IS NULL ";
		$queryproduct = db_execute($conn, $selectproduct, [(int) $segs[2],(int)$segs[2]===44&&wc_test_product_access($conn)?1:0]);
		$numrowproduct = db_num_rows($queryproduct);
		//echo "rows = " .$numrowssection . "<br>";
		//echo $selectproduct ;
        $rowproduct = db_fetch_assoc($queryproduct);
        $promodel=$rowproduct["model"];

	// GET Additional Product Image
//		$selectgallery = "SELECT * FROM `product-gallery` WHERE `productid` = '" . $segs[2] . "' AND `showonweb` = 'Yes' ORDER BY `sort` " ;
//		$querygallery = db_query($conn,$selectgallery);
//		$numrowgallery = db_num_rows($querygallery);
		
/*
		$productimage2 = 'pink_and_white_spray.jpg';
		$productimage3 = 'white_lily_spray.jpg';
		$productimage4 = 'vibrant_hand-tied.jpg';
*/			
	// GET SECTION
		$selectsection = "SELECT heading FROM sections WHERE id = ?";
		$querysection = db_execute($conn,$selectsection,[$rowproduct['section']]);
		$numrowsection = db_num_rows($querysection);
		//echo "rows = " .$numrowssection . "<br>";
		//echo $selectsection ;
		$rowsection = db_fetch_assoc($querysection);
			
		//shoptext table
		$sqlgetshoptext = "select * from shoptext";
		$querygetshoptext=db_query($conn,$sqlgetshoptext);
		while($resgetshoptext=db_fetch_assoc($querygetshoptext)){

			$name=$resgetshoptext["name"];
			$value=$resgetshoptext["text"];

			if($name=="buypagecardtext"){
				$cardtext=$value;
			}
    
			if($name=="buypagefloristchoice"){
				$floristchoicetext=$value;
			}
		}

?>

<div class="cart_product">

	<div class="container">

		<div class="row">

		<div class="col-md-12">

			<h4 class="pb-3"><?php echo wc_e($rowsection["heading"] ?? '') . ": " . $rowproduct["name"] ; ?></h4>
		<?php//echo $selectproduct ; ?>
		<?php// echo $selectsection ; ?>

		</div>

		</div>

       

		<div class="row">

			<div class="col-md-6">
				<?php include __DIR__.'/include-product-page-images.php'; ?>
				<div class="producttext" style="padding:40px 0px">
					

					<?php echo $rowproduct["text"] ; 
					if ($rowproduct["model"] == '2') {
					echo "<p><em>$floristchoicetext</em></p>" ;
					}
					?>
				</div>


			</div>
			
			<!-- RIGHT COL -->

			<div class="col-md-6">

			<div class="card_info">

				

				<?php
            //	include("includes/include-add-2-cart.php");	// Design based version (coder)
            
           // include("includes/include-buy-button-1.php");
				include __DIR__.'/include-flower-buy-button.php'; // Current validated checkout only.
				?>
			</div>

			<div class="giftidea">

				<h4>Gift ideas </h4>
				<?php
					$shoptextname = 'giftideastext';
					include("includes/include-add-shoptext.php") ;
				?>


				<div class="row justify-content-center" style="text-align:center;">

                    <div class="col-md-3 col-3">

						<?=wc_product_image_tag($conn,'chocolates_3.jpg','Box of Chocolates','img-fluid','120px')?><br>Box of Chocolates

					</div>

					<div class="col-md-3 col-3">

						<?=wc_product_image_tag($conn,'bramble_bear.jpg','Teddy Bear','img-fluid','120px')?>Teddy Bear

					</div>
					
					<div class="col-md-3 col-3">

						<?=wc_product_image_tag($conn,'card-group-shot.jpg','Larger Themed Card','img-fluid','120px')?>Larger Themed Card

					</div>
					

				</div>

			</div>

		</div>

		</div>

		<div class="row">

			<div class="col-md-12">

				<!-- Extra text area under products if needed -->
				<!--<p class="text-center pt-5 pb-0">Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.</p> -->
			</div>

		</div>

	</div>

</div>


<!-- Similar Products -->
<?php 
	$frompage = 'product' ;
	$quickbuyheading = 'Similar Products' ;
	include ("./includes/content-quick-buys.php") ;
?>


<!-- END page-product.php -->

