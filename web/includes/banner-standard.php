<!-- START banner-large.php  Layout id # 5 -->

<?php
		$selectbannertop1 = "SELECT * FROM `banner` WHERE `page` = '" . $rowpage['id'] . "' AND `position` = 'Top' AND `showonweb` = 'Yes' ORDER BY `sort` ";
		$querybannertop1 = db_query($conn,$selectbannertop1);
		$numrowbannertop1 = db_num_rows($querybannertop1);
		//echo "rows = " .$numrowsbannertop1 . "<br>";
		// echo $selectbannertop1 ;
		$active = 'active' ; 
?>

<div class="slider_sec">

	<div id="carouselExampleCaptions" class="carousel slide" data-bs-ride="carousel">

		<div class="carousel-inner">
			
			
			<?php				
			while ($rowbanner1 = db_fetch_assoc($querybannertop1) )
			{
				
			echo "<div class='carousel-item ". $active . "'>" ;

			  echo "<img src='". $baseURL . "/filestore/images/content/" . $rowbanner1["image"] . "' class='d-block w-100' alt='...'>" ;

			  echo "<div class='carousel-caption d-md-block'>" ;

				echo "<h5>" . $rowbanner1["title"] . "</h5>" ;

				echo "<p>" . $rowbanner1["text"] . "</p>" ;
				
				// Of Link
				if ($rowbanner1["subtitle"]  AND $rowbanner1["linkpage"])
				{
				// Look up url for link page
						// Get URL
						$selectlinkurl = "SELECT `slug` FROM `pages` WHERE `id` = '" . $rowbanner1["linkpage"] . "' ";
						$querylinkurl = db_query($conn,$selectlinkurl);
						$rowlinkurl = db_fetch_assoc($querylinkurl) ;
					
				echo "<a href='" . $baseURL . "/" . $rowlinkurl["slug"] . "/" . $rowbanner1["linkvar"] . "'><button class='btn btn-info'>" . $rowbanner1["subtitle"] . "</button></a>" ;
				//	echo "<a href='#' class='btn btn-info'>" . $rowbanner1["subtitle"] . "</a>" ;
				}

		  	echo "</div>" ;

		echo "</div>" ;
				if ($active == 'active') {$active='';}
				
				}
			?>

		</div>

	</div>

</div>
<!-- START banner-large.php -->
