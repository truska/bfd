<!-- START include-testimonial-random.php -->
	<?php
		echo "<h3>What our client's say:</h3>" ;

		$selectrandomtestimonial = "SELECT `id` FROM `testimonial` WHERE  `showonweb` = 'Yes' " ;
		$queryrandomtestimonial = db_query($conn,$selectrandomtestimonial) ;
		$numrowrandomtestimonial = db_num_rows($queryrandomtestimonial);

		$numrowrandomtestimonial = db_num_rows($queryrandomtestimonial);
		if ($numrowrandomtestimonial > 0 )
		$displayrecord = rand(1, $numrowrandomtestimonial) - 1;

		$selectrandomtestimonial = "SELECT * FROM `testimonial` WHERE `showonweb` = 'Yes' LIMIT " . $displayrecord . ",1";
		$queryrandomtestimonial = db_query($conn,$selectrandomtestimonial) ;
		$selectrandomtestimonial = db_fetch_assoc($queryrandomtestimonial) ;
		echo "<p>" . $selectrandomtestimonial["shorttext"] . "<br>" ;
			echo "<em>- " .  $selectrandomtestimonial["from"] . "</em>" ;
	?>
<!-- END include-testimonial-random.php -->