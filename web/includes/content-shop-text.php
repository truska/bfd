<!-- START content-shop-text.php #61 -->

<!-- Bring Shop text through as a variable -->
<!-- $pageshoptext = [Shop text variable] -->

	<div class="aboutcontent">

		<div class="container">

			<div class="row">

				<div class="col-md-12">
<style>
	.lgtext p {font-size:1.1em;padding-bottom:1.3em;padding-top:0px;	}		
</style>
					
					<?php
					if ($rowcontent["showheading"] == 'Yes') {
							echo "<h1 class='titletext'>" . $rowcontent["heading"] . "</h1>" ;
						}
					
					
						echo "<div class='lgtext'>" ;
					
						echo $rowcontent["text"] ;
					 	
						echo "<p>" . $pageshoptext . "</p>" ; // passed form source
					
						echo "</div>" ;
					?>
				</div>

			</div>

		</div>

	</div>
<!-- END content-shop-text.php.php -->