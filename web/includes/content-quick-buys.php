<!-- START content-quick-buys.php Layout # 22-->
<?php
$frompage = $frompage ?? '';
$quickbuyheading = $quickbuyheading ?? '';
if($frompage==='product'){include __DIR__.'/product-recommendations.php';return;}
$listingSection=(($segs[0]??'')==='flowers'||(int)$rowpage['id']===44)&&($segs[1]??'')!=='all'?wc_product_browsing_section($conn,$segs[2]??null):null;
$productSectionSuffix=$listingSection!==null?'?section='.$listingSection:'';
$selectproducts1 = "SELECT id,product FROM `product-page` WHERE page = ? AND showonweb = 'Yes' ORDER BY sort";
$productListParams = [$rowpage['id']];
if ($segs[0] === 'flowers' || (int) $rowpage['id'] === 44) {
    $selectproducts1 = "SELECT * FROM `product-section` WHERE sectionid = ? AND showonweb = 'Yes' ORDER BY sort";
    $productListParams = [$segs[2]];
}
if ((int) $rowpage['id'] === 44 && $segs[1] === 'all') {
    $selectproducts1 = "SELECT * FROM products WHERE showonweb = 'Yes' AND archived_at IS NULL ORDER BY price";
    $productListParams = [];
}
$queryproducts1 = db_execute($conn, $selectproducts1, $productListParams);
$numrowproducts1 = db_num_rows($queryproducts1);
?>

	<div class="quickbuy">

		<div class="container">

			<div class="row">
				
			<?php
			//	echo "<br>" . $selectproducts1 ;
			if ($quickbuyheading) {
				echo "<div class='col-12'>" ;echo "<h3>" . $quickbuyheading . "</h3></div>" ;
			}
			while ($rowproducts1 = db_fetch_assoc($queryproducts1) )
			{
                $listingProductId = (int)($rowproducts1['product'] ?? 0);
                if ((int)$rowpage['id'] === 44) {
                    $listingProductId = (int)($segs[1] === 'all' ? ($rowproducts1['id'] ?? 0) : ($rowproducts1['productid'] ?? 0));
                }
                $queryproducts = db_execute($conn,"SELECT * FROM products WHERE id=? AND showonweb='Yes' AND archived_at IS NULL",[$listingProductId]);
				while ($rowproducts = db_fetch_assoc($queryproducts) )
				{
					$file_name = pathinfo($rowproducts["image"]);
/*
					echo $file_name['dirname'], "\n";
					echo $file_name['basename'], "\n";
					echo $file_name['extension'], "\n";
*/	
				if($rowproducts["shorttext"]) {$imagetag = "" . $rowproducts["shorttext"] . "" ;} else {$imagetag = "" . $rowproducts["name"] . "" ;}
					
				echo "<div class='col-md-3 col-6' style='padding-bottom:20px;'>" ;
					
					// check and set image for Ocassion / section  page
					$productimage = $rowproducts["image"] ;
					if ($rowpage['id'] == '44'){
						if ($rowproducts1["image"] ) {
							$selectimage = "SELECT * FROM `product-gallery` WHERE id=?";
							$queryimage = db_execute($conn,$selectimage,[(int)$rowproducts1['image']]);
							$rowimages = db_fetch_assoc($queryimage);
							
							$productimage = $rowimages["image"] ;
						}
					}
					if ($rowpage['id'] == '44' AND $segs['1'] == 'all' ){	// ALL Producst
						$productimage = $rowproducts["image"] ;
					}
						echo "<div class='card' style='width: 15rem;'>" ;
							echo "<a href='" . $baseURL . "/product/" . rawurlencode($file_name['filename']) . "/" . $rowproducts["id"] . $productSectionSuffix . "' >";
						  echo wc_product_image_tag($conn,$productimage,$imagetag,'card-img-top','(min-width: 768px) 240px, 50vw');

						  echo "<div class='card-body'>" ;
							echo "<h5 class='card-title'><span style='font-size:14px;'>" . wc_e($rowproducts["name"]) . "</span><br>" ;
							echo "<span style='font-size:14px;'>from</span> " . $Curr ." ". number_format($rowproducts["price"],2) . "</h5>" ;
						  echo "</div>" ;
							echo "</a>" ;
						echo "</div>" ;

					echo "</div>" ;
				}
			}
			?>
				
				

		</div>
	</div>
</div>
<!-- END content-quick-buys.php -->