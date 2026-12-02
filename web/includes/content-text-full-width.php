<!-- START content-text-full-width.php #21 -->
	<div class="aboutcontent">

		<div class="container">

			<div class="row">

				<div class="col-md-12">
<style>
	/*.lgtext {padding-bottom:2em;}*/
	.lgtext p {font-size:1.1em;padding-bottom:1.3em;padding-top:0px;	}		
	/*.titletext {padding-bottom:1em;}*/
</style>
					
					<?php
						if ($contentcount == '1'){
							if ($rowcontent["showheading"] == 'Yes') {
									echo "<h1 class='titletext'>" . wc_e($rowcontent["heading"]) . "</h1>" ;
								}
						}
					
						if ($contentcount > '1'){
							echo "<hr>";
								if ($rowcontent["showheading"] == 'Yes') {
									echo "<h2 class='titletext'>" . wc_e($rowcontent["heading"]) . "</h2>" ;
								}
						}
					
					if ($rowpage["id"] == '1') // Home page
						echo "<div class='lgtext'>" ;
					
						echo $rowcontent["text"] ;
						//	<p class="text-center pt-1 pb-0">Slightle larger text in pare - to be used home page</p>
					
					if ($rowpage["id"] == '1') // Home page
						echo "</div>" ;
					?>
				</div>

			</div>

		</div>

	</div>
<!-- END content-text-full-width.php -->