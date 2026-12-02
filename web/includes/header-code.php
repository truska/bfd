<!-- START header-code.php -->

    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="shortcut icon" href="favicon.ico" type="image/x-icon">
    <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->
    
    <?php include(__DIR__ . "/metadata.php"); ?>

<link rel="stylesheet" href="/assets/vendor/bootstrap/5.3.9/bootstrap.min.css">

<!--<link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.13.1/css/all.css"> -->

<link rel="stylesheet" href="<?php echo $baseURL ; ?>/css/magiczoomplus.css">

<link rel="stylesheet" type="text/css" href="https://cdnjs.cloudflare.com/ajax/libs/prettify/r298/prettify.min.css">

<link rel="stylesheet" href="<?php echo $baseURL ; ?>/css/custom.css?v=20261202-8">

<link rel="stylesheet" href="<?php echo $baseURL ; ?>/css/responsive.css" media="all">

<script src="https://kit.fontawesome.com/7424f9a540.js" crossorigin="anonymous"></script>

	<?php
        echo $rowpage["headercode"] ;

		if ( $prefs["prefShowSiteSeal"]=='Yes') {
			include("includes/include-ssl-header-code.php"); 
		}

        include("custom-css.php"); 
        
        $prefix=$prefshop['prefFile'];
		//include("header-scripts.php"); 
	?>






<!-- END header-code.php -->
<script src="/assets/vendor/jquery/3.8.0/jquery.min.js"></script>
<script src="/js/postcode-format.js?v=1" defer></script>
