<!-- START banner-specials-bottom.php -->
<div style="padding-bottom:30px;">
<?php
		$selectbannerbottom1 = "SELECT * FROM `banner` WHERE `page` = '" . $rowpage['id'] . "' AND `position` = 'Bottom' AND `showonweb` = 'Yes' ORDER BY `sort` ";
		$querybannerbottom1 = db_query($conn,$selectbannerbottom1);
		$numrowbannerbottom1 = db_num_rows($querybannerbottom1);
	//	echo $selectbannerbottom1 ;
	//	echo "rows = " .$numrowbannerbottom1 . "<br>";
		//$active = 'active' ; 
		$bannerbottomcounter = 1 ;
		while ($rowbannerbottom1 = db_fetch_assoc($querybannerbottom1) )
		{
?>
<style>
	.id<?php echo $bannerbottomcounter ;?> {
		background : url(<?php echo $baseURL ;?>/filestore/images/content/<?php echo $rowbannerbottom1["image"];?>);
		background-size: cover;
	}
</style>
<?php

			// Get LINK  URL
		$selectbotbannerpage = "SELECT `slug` FROM `pages` WHERE `id` = '" . $rowbannerbottom1["linkpage"] . "'  AND `showonweb` = 'Yes'" ;
		$querybotbannerpage = db_query($conn,$selectbotbannerpage) ;
		//$numrowspecialpage = db_num_rows($querspecialpage);
		//echo "<p>Num Rows = " . $numrowspecialpage . "</p>";
		//echo "<p>select specialpage = " . $selectspecialpage . "</p>" ;
		$rowsbotbannerpage = db_fetch_assoc($querybotbannerpage) ;

		echo "<div class='special_days id" . $bannerbottomcounter . " mb-4'>" ;

			echo "<div class='container'>" ;

				echo "<div class='row'>" ;

					echo "<div class='col-md-10 offset-1'>" ;

						echo "<h3>" . $rowbannerbottom1["title"] . "</h3>" ;

						echo "<p>" . $rowbannerbottom1["text"] . "</p>" ;
			

						echo "<a href='" . $baseURL . "/" . $rowsbotbannerpage["slug"] . "/" . $rowbannerbottom1["linkvar"] . "'>" . $rowbannerbottom1["subtitle"] . "</a>" ;

					echo "</div>" ;

				echo "</div>" ;

			echo "</div>" ;

		echo "</div>" ;
		$bannerbottomcounter ++ ;
		}
?>
	</div>
<!-- END banner-specials-bottom.php -->