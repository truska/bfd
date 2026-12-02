<!-- START banner-large.php -->

<?php
$currdate =  date('Y-m-d') ;


		//$selectbannertop1 = "SELECT * FROM `banner` WHERE `page` = '" . $rowpage['id'] . "' AND `position` = 'Top' AND `showonweb` = 'Yes' ORDER BY `sort` ";

		//seasonal option
		$selectbannertop1 = "SELECT * FROM `banner` WHERE `page` = '" . $rowpage['id'] . "' AND `position` = 'Top' AND `startdate` <= CURDATE() AND `enddate` >= CURDATE() AND `showonweb` = 'Yes' ORDER BY `sort` ";

		//$selectbannertop1 = "SELECT * FROM `banner` WHERE `startdate` <= CURDATE() AND `enddate` <= CURDATE() ";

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
				if ($rowbanner1["startdate"]) {$startdate = $rowbanner1["startdate"];} else {$startdate = '2020-01-01';}
				if ($rowbanner1["enddate"]) {$enddate = $rowbanner1["enddate"];} else {$enddate = '2030-12-31';}
				
			//	if ($startdate >= $currdate AND $enddate <= $currdate ) 
			//	{
					
					echo "<div class='carousel-item ". $active . "'>" ;

						echo "<img src='". $baseURL . "/filestore/images/content/" . $rowbanner1["image"] . "' class='d-block w-100' alt='...'>" ;

						echo "<div class='carousel-caption d-md-block'>" ;

							echo "<h5>" . $rowbanner1["title"] . "</h5>" ;

							echo "<p>" . $rowbanner1["text"] . "</p>" ;

							// Of Link
							if ($rowbanner1["subtitle"] AND $rowbanner1["linkpage"])
							{
								// Get URL
								$selectlinkurl = "SELECT `slug` FROM `pages` WHERE `id` = '" . $rowbanner1["linkpage"] . "' ";
								$querylinkurl = db_query($conn,$selectlinkurl);
								$rowlinkurl = db_fetch_assoc($querylinkurl) ;

								echo "<a href='" . $baseURL . "/" . $rowlinkurl["slug"] . "/" . $rowbanner1["linkvar"] . "' class='btn btn-info banner-cta'>" . $rowbanner1["subtitle"] . "</a>" ;
							}

		  				echo "</div>" ;
		  			echo "</div>" ;
				
						if ($active == 'active') {$active='';}
			//	}
			}

			?>

		</div>

	</div>
</div>
<!-- END banner-large.php -->
