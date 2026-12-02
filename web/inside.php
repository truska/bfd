<?php
require_once dirname(__DIR__) . '/private/commerce/bootstrap.php';
wc_current_cart($conn);
require __DIR__ . '/includes/controller.php';
if (basename($pageLayout) === 'contacthandler.php' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { wc_csrf_check(); }
?>
<!-- START inside.php -->
<!DOCTYPE html>
<html lang="en">
  <head>

 	<!-- START Head -->
 	<?php 
	  	 
	 	include("includes/header-code.php"); 
	  	
		include("includes/google.php"); 
	  ?>	  
<!-- End Head -->
  </head>


<?php
	echo "<body>";
		if ($slugID > 1 ) {
			if ($rowpage["bannerlayout"] ) {
				echo "<div class='pagetopbannerbg'>" ;
				}
				else
				{
					echo "<div class=''>" ;
				}
			
			}
	
			include("includes/header.php"); 
	
			if ($slugID == 1 ){
			include("includes/banner-large.php"); 
			}
	
		if ($slugID > 1 ) {
			echo "</div> " ;
		}

			echo "<div class=''> " ;
	
            $pageTemplate = wc_storefront_template($pageLayout, 'page');
            if ($pageTemplate !== null) {
                include $pageTemplate;
            } else {
                error_log('Missing or invalid page template for page ' . (int) $slugID);
                http_response_code(500);
                echo '<p>This page is temporarily unavailable.</p>';
            } 
	
			/*
				include("includes/content-section-grid.php");
				include("includes/content-text-full-width.php");
				include("includes/content-quick-buys.php");
				include("includes/content-text-full-width.php");
				include("includes/banner-specials-bottom.php");
			*/
	
			echo "</div> " ;
	
         //   include("includes/body.php") ; 

		include("includes/footer.php");
		include("includes/footer-code.php"); // see notes in file
?>
	<!-- END Body -->


  </body>
</html>
<!-- END inside.php -->