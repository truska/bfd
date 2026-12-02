<!-- START content-terms-text.php #48 -->
	<div class="termscontent">

		<div class="container">

			<div class="row">

				<div class="col-md-12">
<style>
	.lgtext {padding-bottom:2em;}
	.lgtext p {font-size:1.2em;padding-bottom:1px;padding-top:1px;	}		
	.titletext {padding-bottom:1em;}
</style>
					<hr>
					<?php if ($rowcontent["showheading"] == 'Yes') {
						echo "<h4 class='titletext'>" . $rowcontent["heading"] . "</h4>" ;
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
<!-- END content-terms-text.php -->