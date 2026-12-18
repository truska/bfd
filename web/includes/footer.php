<!-- START footer.php -->
<div class="footer_sec">

	<div class="container">

		<div class="row">

			<div class="col-md-3 col-12">

				<div class="itemfooter">
					<h3>Quick Links</h3>
					<!-- Column 1 from menu -->					
					<?php
					// Col Menu SQL from menu table
					$selectfooter1 = "SELECT * FROM `menu` WHERE `footercol` = '1' AND `showonweb` = 'Yes' ORDER BY `menu` , `submenu` ";
					$queryfooter1 = db_query($conn,$selectfooter1);
					while ($rowfooter1 = db_fetch_assoc($queryfooter1) ) {
						// Get Page URL
						$selectfooter1slug = "SELECT `slug` FROM `pages` WHERE `id` = '" . $rowfooter1["page"] . "' ";
						$queryfooter1slug = db_query($conn,$selectfooter1slug);
						$rowfooter1slug = db_fetch_assoc($queryfooter1slug) ;
						
						echo "<a href='" . $baseURL . "/" . $rowfooter1slug["slug"] . "/" . $rowfooter1["URLVar"] . "'>" . $rowfooter1["title"] ."</a>" ;
					}
					?>

				</div>

			</div>

			<div class="col-md-5 col-12">

				<div class="itemfootercontact">
				<?php
					echo "<h3>" . getCompanyName($prefs) . "</h3>" ;
					
					echo "<div class='row g-0' >" ;
						echo "<div class='col-md-12 col-sm-6 col-6' >" ;
						  echo "<p>Shop Locations:</p>" ;
						  echo "<p>" . getAddressShort($prefs) . "</p>" ;
						  echo "<p><i class='far fa-phone' aria-hidden='true'></i>&nbsp;<a href='tel:" . getTel2Int($prefs) . "'>" . getTel2($prefs) . "</a></p>" ;
					echo "</div>" ;

					echo "<div class='col-md-12 col-sm-6 col-6'>" ;
					  echo "<p>" . get2AddressShort($prefs) . "</p>" ;
					  echo "<p><i class='far fa-phone' aria-hidden='true'></i>&nbsp;<a href='tel:" . getTel1Int($prefs) . "'>" . getTel1($prefs) . "</a></p>" ;
					echo "</div>" ;
				echo "</div>" ;
					
				echo "<p><i class='far fa-at' aria-hidden='true'></i>&nbsp;<a href='mailto:" . getEmail($prefs) . "'>" . getEmail($prefs) . "</a></p>" ;
				?>
				</div>

			</div>

			<div class="col-md-4 col-12">

				<ul class="socialink">
				<?php


					if (!empty($prefs["prefFacebookURL"])) 
					{
						if (!empty($prefs["prefFacebookALT"])) {$facebooktag = $prefs["prefFacebookALT"] ;} else {$facebooktag = "Follow " . $prefs["prefCompanyName"]. " on FaceBook" ;}
						echo "<li><a href='" . $prefs["prefFacebookURL"] . "' target='_blank'alt='".$facebooktag."' title='".$facebooktag."'><i class='fab fa-facebook-square' aria-hidden='true'></i></a></li>" ;
					}
					if (!empty($prefs["prefGoogleplusURL"])) {
						if (!empty($prefs["prefGoogleplusALT"])) {$googeplustag = $prefs["prefGoogleplusALT"] ;} else {$googeplustag = "Follow " . $prefs["prefCompanyName"]. " on GooglePlus" ;}
						echo "<li><a href='" . $prefs["prefGoogleplusURL"] . "' target='_blank'alt='".$googeplustag."' title='".$googeplustag."'><i class='fa fa-google-plus' aria-hidden='true'></i></a></li>" ;
					}
					if (!empty($prefs["prefInstagramURL"])) {
						if (!empty($prefs["prefInstagramALT"])) {$instagramtag = $prefs["prefInstagramALT"] ;} else {$instagramtag = "Follow " . $prefs["prefCompanyName"]. " on GooglePlus" ;}
						echo "<li><a href='" . $prefs["prefInstagramURL"] . "' target='_blank'alt='".$instagramtag."' title='".$instagramtag."'><i class='fa fa-instagram' aria-hidden='true'></i></a></li>" ;
					}
					if (!empty($prefs["prefTwitterURL"])) {
						if (!empty($prefs["prefTwitterALT"])) {$twittertag = $prefs["prefTwitterALT"] ;} else {$twittertag = "Follow " . $prefs["prefCompanyName"]. " on Twitter" ;}
						echo "<li><a href='" . $prefs["prefTwitterURL"] . "' target='_blank'alt='".$twittertag."' title='".$twittertag."'><i class='fa fa-twitter' aria-hidden='true'></i></a></li>" ;
					}
					if (!empty($prefs["prefLinkedinURL"])) {
						if (!empty($prefs["prefLinkedinALT"])) {$linkedintag = $prefs["prefLinkedinALT"] ;} else {$linkedintag = "Follow " . $prefs["prefCompanyName"]. " on LinkedIn" ;}
						echo "<li><a href='" . $prefs["prefLinkedinURL"] . "' target='_blank'alt='".$linkedintag."' title='".$linkedintag."'><i class='fa fa-linkedin' aria-hidden='true'></i></a></li>" ;
					}
					if (!empty($prefs["prefYouTubeURL"])) {
						if (!empty($prefs["prefYouTubeALT"])) {$youtubetag = $prefs["prefYouTubeALT"] ;} else {$youtubetag = "Follow " . $prefs["prefCompanyName"]. " on YouTube" ;}
						echo "<li><a href='" . $prefs["prefYouTubeURL"] . "' target='_blank' alt='".$youtubetag."' title='".$youtubetag."'><i class='fab fa-youtube-square' aria-hidden='true'></i></a></li>" ;
					}
					if (!empty($prefs["prefTripAdvisorURL"])) {
						if (!empty($prefs["prefTripAdvisorALT"])) {$tripadvisortag = $prefs["prefTripAdvisorALT"] ;} else {$tripadvisortag = "Follow " . $prefs["prefCompanyName"]. " on Trip Advisor" ;}
						echo "<li><a href='" . $prefs["prefTripAdvisorURL"] . "' target='_blank' alt='".$tripadvisortag."' title='".$tripadvisortag."'><i class='fab fa-tripadvisor' aria-hidden='true'></i></a></li>" ;
					}
					//Calendar / Booking
					if (!empty($prefs["prefCalendarURL"])) {
						if (!empty($prefs["prefCalendarALT"])) {$calendartag = $prefs["prefCalendarALT"] ;} else {$calendartag = "Check Availability and Book " . $prefs["prefCompanyName"]. "" ;}
						echo "<li><a href='" . $prefs["prefCalendarURL"] . "' target='_blank' alt='".$calendartag."' title='".$calendartag."'><i class='far fa-calendar-alt' aria-hidden='true'></i></a></li>" ;
					}
					if (!empty($prefs["prefMailchimpURL"])) {
						if (!empty($prefs["prefMailchimpALT"])) {$mailchimptag = $prefs["prefMailchimpALT"] ;} else {$mailchimptag = "Follow " . $prefs["prefCompanyName"]. " on Mailchimp" ;}
						echo "<li><a href='" . $prefs["prefMailchimpURL"] . "' target='_blank' alt='".$mailchimptag."' title='".$mailchimptag."' ><i class='fa fa-envelope' aria-hidden='true'></i></a></li>" ;
					}
				?>
				</ul>				

				<div class="iteminfox">
					<h3>Bespoke delivery service:</h3>
					<img src="<?php echo $baseURL ; ?>/filestore/images/logos/belfast-flower-delivery.png" alt="Flowers Delivered in Belfast and Surrounding  areas by Flowers by Reid's">
				</div>

				<div class="testimonialfooter">
					<?php
						include("includes/include-testimonial-random.php") ;
					?>
				</div>

			</div>

			
			
		</div>

	</div>



	

</div>



<div class="copyright">

	<div class="container">

		<div class="row">

			<div class="col-md-6">

				<div class="imprintfooter">

					<p>@ Copyright <?php echo getCompanyName($prefs) ; ?> <?=date("Y");?> | <a href="<?php echo $baseURL ; ?>/privacy-policy">Privacy</a> | <a href="<?php echo $baseURL ; ?>/terms-conditions">T&Cs</a></p>

				</div>

			</div>

			<div class="col-md-6">

				<div class="text-end imprintfooter">

					<div><form id="test-product-access" method="post" action="/wccms/test-product-access.php" hidden><input type="hidden" name="csrf_token" value=""><button type="submit" style="border:0;background:none;color:inherit;padding:0;text-decoration:underline">Test Product</button> | </form>TVS4 | <a href="https://www.digita.agency" target="_blank">designed and coded by digita | Powered by WITE Canvas</a></div><script src="/js/test-product-access.js" defer></script>

				</div>

			</div>

		</div>

	</div>

</div>

<!-- END footer.php -->