<!-- START content-contact.php  Layout id= 9 -->
	<script src='https://www.google.com/recaptcha/api.js'></script>
	<script type="text/javascript" src="js/custom.js"></script>

	<div class="">

		<div class="container">

			<div class="row">

	
<?php

	// Contact settings already loaded centrally; no legacy secret queries.

		echo "<div class='col-lg-12'>" ; // Heading
			if ($rowcontent["showheading"] == 'Yes' )
			{
				echo "<h1>"	. $rowcontent["heading"] . "</h1>" ;
			}
		echo "</div>" ;

			
		echo "<div class='col-lg-6 col-sm-6 col-12 body-area-left'>" ; // Left Column wit sub head and text 1
			
				if (!empty($rowcontent["subhead1"]))
				{
					echo "<h2>"	. $rowcontent["subhead1"] . "</h2>" ;
				}
			


			  echo "<p><strong>" . getCompanyName($prefs) . "</strong></p>" ;
			  echo "<p>" . getAddressShort($prefs) . "</p>" ;
				
			  echo "<p><i class='fas fa-phone' aria-hidden='true'></i>&nbsp;<a href='tel:" . getTel1Int($prefs) . "'>" . getTel1($prefs) . "</a></p>" ;
				
			  echo "<p>" . get2AddressShort($prefs) . "</p>" ;
				
			  echo "<p><i class='fas fa-phone' aria-hidden='true'></i>&nbsp;<a href='tel:" . getTel2Int($prefs) . "'>" . getTel2($prefs) . "</a></p>" ;
				
			  echo "<p><i class='fas fa-at' aria-hidden='true'></i>&nbsp;<a href='mailto:" . getEmail($prefs) . "'>" . getEmail($prefs) . "</a></p>" ;
				
				if ($rowcontent["subheading"])
				{
					echo "<h3>"	. $rowcontent["subheading"] . "</h3>" ;
				}
				
				if ($rowcontent["text"])	
				{
					echo ""	. $rowcontent["text"] . "" ;
				}
				if ($rowcontent["image"])	
				{

					echo "<img src='filestore/images/content/"	. $rowcontent["image"] . "' class='img-fluid' alt='"	. $rowcontent["title"] . " " . $rowcontent["subhead1"] . "'>" ;
				}
			echo "<p>&nbsp;</p>" ;

			//echo "<img src='filestore/images/content/contact-answered.jpg' class='img-fluid'>"
		echo "</div>" ;

//<!-- Col Right - Form -->
			
		echo "<div class='col-lg-6 col-sm-6 col-12 body-area-right'>" ; // Right Column
			
				if (!empty($rowcontent["subhead2"]))
				{
					echo "<h2>"	. $rowcontent["subhead2"] . "</h2>" ;
				}
				if ($rowcontent["text2"])	
				{
					echo ""	. $rowcontent["text2"] . "" ;
				}
			

				{
                include("includes/contact-form.php"); 
?>

					<?php
				echo "<p>&nbsp;</p>" ;

				}
			
			?>

			<?php
			echo "</div>" ;

			echo "<div class='col-lg-12'>" ; // Map
					echo "" . getGoogleMap($prefs) . "";
			echo "</div>" ;
		?>
		</div>
	</div>
</div>
<!-- END content-contact.php -->
		