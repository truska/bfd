<!-- START custom-css.php -->
<!-- Seasonal Module for banner -->

<?php
if($rowpage['bannerlayout'] ){

$today =  date('Y-m-d') ;
// Default banner image

$bannerimage = $prefs['prefDefaultBanner'] ;

// Initial Banner fue soucred from wth Controller and appsed using variable $pagetopbannerbg 
if ($pagetopbannerbg ) {$bannerimage = $pagetopbannerbg ;}

// Season Rules for Home Page banner
if ($slugID == '1'){
		$selectbanner = "SELECT * FROM `banner` WHERE `page` = '" . $rowpage['id'] . "' AND `position` = 'Top' AND `startdate` <= '" . $today . "' AND `enddate` >= '" . $today . "' AND `showonweb` = 'Yes' ORDER BY `sort` LIMIT 1 ";
		$querybanner = db_query($conn,$selectbanner) ;
		$rowbanner = db_fetch_assoc($querybanner) ;
	
		$bannerimage = $rowbanner['image'] ;
}

// Extra code here to set up seasonal / sectional headers
if ($slugID == '44'){
	//Get Banner from ection table
		$selectsectionbanner = "SELECT `bannerimage` FROM `sections` WHERE `id` = ? AND `showonweb` = 'Yes' ";
		$querysectionbanner = db_execute($conn,$selectsectionbanner,[$segs[2]]);
		$rowsectionbanner = db_fetch_assoc($querysectionbanner) ;

		if ($rowsectionbanner["bannerimage"]) {
			$bannerimage = $rowsectionbanner["bannerimage"] ;
		}
		else		
		{
			$bannerimage = $prefs['prefDefaultBanner'] ;
		}
	
}
// Check if a value for image is found -if not default
if ($bannerimage == "") {$prefs['prefDefaultBanner'] ;}	

//Check id file exisst - if not default
	//Code here 

//echo "<h1>" . $selectbanner . "</h1>" ;
?>
<style>
.pagetopbannerbg{
	background: url("<?php echo $baseURL . "/filestore/images/content/" . $bannerimage ;?>");
	background-repeat: no-repeat;
	background-position: center;
	background-size: cover;
	padding-bottom: 12em;
	margin-bottom:50px;
</style>

<?php
}
?>
<!-- END custom-css.php -->