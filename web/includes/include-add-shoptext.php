<!-- START include-add-shoptext.php -->			
<?php
// Uses variable $shoptextname to pass though
// Code to copy to use
/*
	$shoptextname = 'emptycart'; // Name of filed in shoptext
	include("includes/include-add-shoptext.php") ;
*/


	$selecttext = "SELECT `text` FROM `shoptext` WHERE `name` = '" . $shoptextname . "' " ;
	$querytext = db_query($conn,$selecttext);
	$rowtext = db_fetch_assoc($querytext);
	echo "<p>" . $rowtext["text"] . "<p>" ;
?>
<!-- END include-add-shoptext.php -->