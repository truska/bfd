<!-- START content-section-grid.php -->
<?php
		$selectsections1 = "SELECT `id` , `section`,`var`,`var0` FROM `sections-page` WHERE `page` = '" . $rowpage['id'] . "' AND `showonweb` = 'Yes' ORDER BY `sort`";
		$querysections1 = db_query($conn,$selectsections1);
		$numrowsections1 = db_num_rows($querysections1);
		//echo "rows = " .$numrowssections1 . "<br>";
		//echo $selectsections1 ;
	//	echo "Slug id = " . $slugID ;
?>
	<div class="latest_product_sec">

		<div class="container">

			<div class="row">
			<?php				
			while ($rowsections1 = db_fetch_assoc($querysections1) )
			{
			$selectsections = "SELECT * FROM `sections` WHERE `id` = '" . $rowsections1['section'] . "'" ;
			$querysections = db_query($conn,$selectsections) ;
				while ($rowsections = db_fetch_assoc($querysections) )
				{
				echo "<div class='col-md-4'>" ;

					echo "<div class='card' style='width: 21rem;'>" ;

					echo "<a href='" . $baseURL ."/" . $rowsections1["var0"] .  $rowsections["url"] . $rowsections1["var"] . "' class=''>" ;
					//echo $rowsections["buttontext"] . "" ;
						echo " <img src='" . $baseURL . "/filestore/images/products/standard/" . $rowsections["image"] . "' class='card-img-top' alt='" . $rowsections["heading"] . " - by Flowers by Reids'>" ;
					echo "</a>" ;

					  echo "<div class='card-body'>" ;

						echo "<h5 class='card-title'>" . $rowsections["heading"] . "</h5>" ;

						echo "<h6>" . $rowsections["subheading"] . "</h6>" ;

						echo "<p class='card-text'>" . $rowsections["sectiontext"] . "</p>" ;

						echo "<a href='" . $baseURL ."/" . $rowsections1["var0"] .  $rowsections["url"] . $rowsections1["var"] . "' class='btn btn-primary'>" . $rowsections["buttontext"] . "" ;
						echo "</a>" ;

					  echo "</div>" ;

					echo "</div>" ;

				echo "</div>" ;
				}
			}
			?>
				
			</div>

		</div>

	</div>
<!-- END content-section-grid.php -->