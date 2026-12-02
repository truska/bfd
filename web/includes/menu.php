<!-- START menu.php -->

<?php
// Top level m Menu SQL from menu table
$selectmenu = "SELECT * FROM `menu` WHERE `menu` > '0' AND `submenu` = '0' AND `showonweb` = 'Yes' ORDER BY `menu` ";
$querymenu = db_query($conn,$selectmenu);
?>
	<nav class="navbar navbar-expand-lg container" data-bs-theme="light">

	  <!-- <a class="navbar-brand" href="#">Navbar</a> -->

	  <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
		<span class="navbar-toggler-icon"></span>
	  </button>

	  <div class="collapse navbar-collapse" id="navbarSupportedContent">

		<ul class="navbar-nav me-auto ms-auto"> <!-- START of menu -->
			
			<?php
			$counter = '1' ;
			while ($rowmenu = db_fetch_assoc($querymenu) ) {
				// Check if Dropdown needed
				$selectmenusub = "SELECT * FROM `menu` WHERE `menu` = '" . $rowmenu["menu"] . "' AND `submenu` > 0 ORDER BY `submenu` ";
				$querymenusubc = db_query($conn,$selectmenusub);
				$numrowmenusubc = db_num_rows($querymenusubc);
				
				if ($numrowmenusubc == 0 ){
					// Get Page URL
					$selectmenuslug = "SELECT `slug` FROM `pages` WHERE `id` = '" . $rowmenu["page"] . "' ";
					$querymenuslug = db_query($conn,$selectmenuslug);
					$rowmenuslug = db_fetch_assoc($querymenuslug) ;

					echo "<li class='nav-item'>" ;
						echo "<a class='nav-link' href='" . $baseURL . "/" . $rowmenuslug["slug"] . "/" . $rowmenu["URLVar"] . "'>" . $rowmenu["title"] . "</a>" ;
					echo "</li>" ;
					$counter ++ ;
				}
				else // Dropdown menu needed for this section
				{
					echo "<li class='nav-item  dropdown'>" ;
						
						echo "<a class='nav-link dropdown-toggle' href='#' id='navbarDropdown" . $counter . "' role='button' data-bs-toggle='dropdown' aria-haspopup='true' aria-expanded='false'>" . $rowmenu["title"] . "</a>" ;
					
						echo "<div class='dropdown-menu' aria-labelledby='navbarDropdown" . $counter . "'>" ;
							// Get Sub Menu entries
							$querymenusub = db_query($conn,$selectmenusub);	

							while ($rowmenusub = db_fetch_assoc($querymenusub) ) {
							//Drop down menu
													// Get Page URL
							$selectmenuslugd = "SELECT `slug` FROM `pages` WHERE `id` = '" . $rowmenusub["page"] . "' ";
							$querymenuslugd = db_query($conn,$selectmenuslugd);
							$rowmenuslugd = db_fetch_assoc($querymenuslugd) ;

								echo "<a class='dropdown-item' href='" . $baseURL . "/" . $rowmenuslugd["slug"] . "/" . $rowmenusub["URLVar"] . "'>" . $rowmenusub["title"] . "</a>" ;
							}
						echo "</div>" ;
					
					echo "</li>" ;
					
					$counter ++ ;

				}
			}
			?>
			
<!--			
		  <li class="nav-item">
			<a class="nav-link" href="<?php echo $baseURL ;?>/florists-choice/1">Florist Choice Flowers</a>
		  </li>


		  <li class="nav-item dropdown">
			<a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
			  Ocassions
			</a>

			<div class="dropdown-menu" aria-labelledby="navbarDropdown">
			  <a class="dropdown-item" href="<?php echo $baseURL ;?>/special-flowers/seasonal/9">Seasonal</a>
			  <a class="dropdown-item" href="<?php echo $baseURL ;?>/special-flowers/valentines/7">Valentines</a>
			  <a class="dropdown-item" href="<?php echo $baseURL ;?>/special-flowers/mothersday/8">Mothers Day</a>
			  <a class="dropdown-item" href="<?php echo $baseURL ;?>/special-flowers/christmas/10">Christmas</a>
			  <a class="dropdown-item" href="<?php echo $baseURL ;?>/special-flowers/anniversary/5">Anniversaries</a>
			  <a class="dropdown-item" href="<?php echo $baseURL ;?>/special-flowers/birthday/6">Birthdays</a>
			  <a class="dropdown-item" href="<?php echo $baseURL ;?>/special-flowers/newbaby/11">New Baby</a>
			  <a class="dropdown-item" href="<?php echo $baseURL ;?>/special-flowers/sympathy/12">Sympathy</a>
			  <a class="dropdown-item" href="<?php echo $baseURL ;?>/special-flowers/all/0">All</a>
			</div>

		  </li>
			
		  <li class="nav-item">
			<a class="nav-link" href="<?php echo $baseURL ;?>/wedding-flowers/2">Weddings</a>
		  </li>


		  <li class="nav-item">
			<a class="nav-link" href="<?php echo $baseURL ;?>/funeral-flowers/4">Funerals</a>
		  </li>


		  <li class="nav-item">
			<a class="nav-link" href="<?php echo $baseURL ;?>/corporate-flowers/3">Corporate</a>
		  </li>
-->
		</ul>

	  </div>

	</nav>
<!-- END menu.php -->