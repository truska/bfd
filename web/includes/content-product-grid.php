<!-- START content-product-grid.php -->
<style>
	.latest_product_sec .card h5 {
		min-height:56px;
	}
	.latest_product_sec .card a {
		padding:0px;
		max-width:100%;
	}
</style>
<?php
    $gridCollection=($segs[0]??'')==='florists-choice'?wc_product_browsing_collection($conn,$segs[1]??null):null;
    $gridQuery=$gridCollection!==null?'?collection='.$gridCollection:'';
		$selectsectionpage = "SELECT * FROM `sections-product` WHERE section = ? AND showonweb = 'Yes' ORDER BY sort";
		$querysectionpage = db_execute($conn, $selectsectionpage, [$segs[1]]) ;
		$numrowsectionpage = db_num_rows($querysectionpage);
		//echo "<p>Num Rows = " .$numrowssectionpage . "</p>";
		//echo "<p>select section-page = " . $selectsectionpage . "</p>" ;
		//echo "Slug id = " . $slugID ;
		//echo "segs[0] = " . $segs[0] . " | segs[1] = " . $segs[1] . " | segs[2] = " . $segs[2] . " | segs[3] = " . $segs[3] . " </p>";
?>
	<div class="latest_product_sec">

		<div class="container">

			<div class="row">
			<?php				
				while ($rowsectionpage = db_fetch_assoc($querysectionpage) )
				{
				$selectproducts = "SELECT * FROM products WHERE id=? AND showonweb='Yes' AND archived_at IS NULL";
				$queryproducts = db_execute($conn,$selectproducts,[(int)$rowsectionpage['product']]);
				$numrowproducts = db_num_rows($queryproducts);
					//echo "<p>Num Rows = " . $numrowproducts . "</p>";
					//echo "<p>select products = " . $selectproducts . "</p>" ;
					while ($rowproducts = db_fetch_assoc($queryproducts) )
					{
						echo "<div class='col-md-4 col-sm-4 col-6'>" ;

						$file_name = pathinfo($rowproducts["image"]);
						if($rowproducts["shorttext"]) {$imagetag = $rowproducts["shorttext"] . "" ;} else {$imagetag = "" . $rowproducts["name"] . "" ;}

						echo "<div class='card' style='width: 21rem;'>" ;
							echo "<a href='" . $baseURL . "/product/" . rawurlencode($file_name['filename'])  . "/" . $rowproducts["id"] . $gridQuery . "'>";
							 	echo wc_product_image_tag($conn,$rowproducts['image'],$imagetag,'card-img-top','(min-width: 768px) 33vw, 50vw');
							echo "</a>" ;

							  echo "<div class='card-body'>" ;

								echo "<h5 class='card-title'>" . wc_e($rowproducts["name"]) . "</h5>" ;					
								//echo "<p class='card-text'>" . $rowproducts["text"] . "</p>" ;
								echo "<p class='card-text'>" . wc_e($rowproducts["shorttext"]) . "" ;
									echo "<br><span style='olor:#dddddd; font-size:10px;'>Produt id # " . $rowproducts["id"] . "</span>" ;
								echo "</p>" ;

								echo "<a href='" . $baseURL . "/product/" . rawurlencode($file_name['filename'])  . "/" . $rowproducts["id"] . $gridQuery . "' class='btn btn-primary'>&pound; " . $rowproducts["price"] . "</a>" ;

							  echo "</div>" ;

							echo "</div>" ;

						echo "</div>" ;
					}
				}
			?>
				
				
			</div>

		</div>

	</div>
<!-- END content-product-grid.php -->