<!-- START menuspecials.php -->
<style>
	.specialmenu li a, 
	.specialmenu li a:link , 
	.specialmenu li a:visited { 
		text-transform: capitalize;
	}
	.specialmenu li a:active, 
	.specialmenu li a:hover , 
	.specialmenu li a:focus { 
		color:red;
	}

</style>
	<div class="bottomnav">

		<div class="container">

			<div class="row">

				<div class="col-md-12">

					<ul class="specialmenu">
						<?php
					//	$today = CURRENT_DATE() ;
					//	$selectmenuspecials= "SELECT *  FROM `promotionmenu` WHERE  `showonweb` = 'Yes' ORDER BY `sort` ";
						$today =  date('Y-m-d') ;
						
						$selectmenuspecials = "SELECT *  FROM `promotionmenu` WHERE `startdate` <= '" . $today . "' AND `enddate` >= '" . $today . "' AND `showonweb` = 'Yes' ORDER BY `sort` ";
						
						//	$selectmenuspecials= "SELECT *  FROM `promotionmenu` WHERE `startdate` > 'today' AND `enddate` < 'today' AND `showonweb` = 'Yes' ORDER BY `prefCat` ";
					//	echo $selectmenuspecials . "<br>";						
						
						$querymenuspecials = db_query($conn,$selectmenuspecials);
						while ($rowmenuspecials = db_fetch_assoc($querymenuspecials) )
						{
							$selectspecialpage = "SELECT `slug` FROM `pages` WHERE `id` = '" . $rowmenuspecials["page"] . "'  AND `showonweb` = 'Yes'" ;
							$queryspecialpage = db_query($conn,$selectspecialpage) ;
						//	$numrowspecialpage = db_num_rows($queryspecialpage);
							//echo "<p>Num Rows = " . $numrowspecialpage . "</p>";
							//echo "<p>select specialpage = " . $selectspecialpage . "</p>" ;
							
							$rowspecialpage = db_fetch_assoc($queryspecialpage) ;
							$url = $baseURL . "/" . $rowspecialpage["slug"] ;
							
							if ($rowmenuspecials["var"] ) {
							$selectspecialsection = "SELECT `url` FROM `sections` WHERE `id` = '" . $rowmenuspecials["var"] . "' " ;
							$queryspecialsection = db_query($conn,$selectspecialsection) ;
							$rowspecialsection = db_fetch_assoc($queryspecialsection) ;
								$url = $url . "/" . $rowspecialsection["url"] . "/" . $rowmenuspecials["var"] ;
							}

							echo "<li><a href='" . $url . "'><b>" . $rowmenuspecials["title"] . ":</b> " . $rowmenuspecials["name"] . "</a></li>" ;
						//	echo "<li><a href='" . $baseURL . "/" . $rowspecialpage["slug"] . "'><b>" . $rowmenuspecials["title"] . ":</b> " . $rowmenuspecials["name"] . "</a></li>" ;
						}
						
				/*		echo "<li><a href='" . $baseURL . "/deliver'><b>NEXT DAY DELIVERY FROM:</b> BELFAST FLOWER DELIVERY</a></li>" ;
						
						
						echo "<li><a href='" . $baseURL . "/seasonal/name/sectionid'><b>NEXT PROMOTION:</b> VALENTINES DAY (TUES: 14TH FEB)</a></li>" ;
							

						echo "<li><a href='" . $baseURL . "/specials'><b>SPECIAL OFFER:</b> LILACS & ROSES - CLICK TO SEE OFFER</a></li>" ;
					*/
							?>
					</ul>

				</div>

			</div>

		</div>

	</div>
<!-- END menuspecials.php -->