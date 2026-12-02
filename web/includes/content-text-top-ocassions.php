<!-- START content-text-top-ocassions.php #42 -->
<?php
//GET Data from Sections Tables
		$selectsection = "SELECT * FROM `sections` WHERE `id` = ? AND `showonweb` = 'Yes'";
		$querysection = db_execute($conn,$selectsection,[$segs[2]]);
		//$numrowsection = db_num_rows($querysection);
		//echo "rows = " .$numrowssections1 . "<br>";
		//echo $selectsections1 ;
		$rowsection = db_fetch_assoc($querysection)


?>
	<div class="aboutcontent">

		<div class="container">

			<div class="row">

				<div class="col-md-12">
<style>
	.lgtext {padding-bottom:2em;}
	.lgtext p {font-size:1.2em;padding-bottom:1px;padding-top:1px;	}		
	/*.titletext {padding-bottom:1em;}*/
</style>
					
					<?php 
						if ($contentcount == '1'){
							echo "<h1 class='titletext'>" . wc_e($rowsection["heading"]) . "</h1>" ;
						}
					
						if ($contentcount > '1'){
							echo "<hr>";
							echo "<h2 class='titletext'>" . wc_e($rowsection["heading"]) . "</h2>" ;
						}
					
					
					if ($rowpage["id"] == '1') // Home page
						echo "<div class='lgtext'>" ;
					
						echo $rowsection["text"] ;
				//		echo "cont = ". $contentcount ;
						//	<p class="text-center pt-1 pb-0">Slightle larger text in pare - to be used home page</p>
					
					if ($rowpage["id"] == '1') // Home page
						echo "</div>" ;
					?>
				</div>

			</div>

		</div>

	</div>
<!-- END content-text-top-ocassions.php -->