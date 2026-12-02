<!-- START contact-form.php -->

        <form class="cmxform" id="commentForm" method="post" action="contacthandler">
            <?php $contactNonce=$_SESSION['wc_contact_nonce']??=bin2hex(random_bytes(24)); ?>
            <input type="hidden" name="csrf_token" value="<?=htmlspecialchars(wc_csrf_token(),ENT_QUOTES,'UTF-8')?>">
            <input type="hidden" name="submission_id" value="<?=htmlspecialchars($contactNonce,ENT_QUOTES,'UTF-8')?>">
            <div style="display:none" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>

            <input type="hidden" class="form-control" name="sourcepage" value="<?php echo $rowpage["slug"] ; ?>">

            <input type="hidden" class="form-control" id="captcha-token" name="token" value="">

            <div class="site-form-group">
                <label for="exampleInputEmail1">Your Name</label>
                <input type="text" class="form-control required" name="realname" required maxlength="128" placeholder="Your Name">
                <span class="error" id="nameError" >Name can only contain alpha-numeric characters</span>
            </div>   
 <!--           <div class="site-form-group">
                <label for="exampleInputEmail1">Company</label>
                <input type="text" class="form-control required" name="Company" placeholder="Company/Business Name if applicable">
                <span class="error" id="companyError" >Company can only contain alpha-numeric and selected characters</span>
   -->
            <div class="site-form-group">
                <label for="exampleInputEmail1">Email Address</label>
                <input type="email" class="form-control required" id="email" name="email" required maxlength="64" placeholder="Email Address">
                <span class="error" id="emailError" >Enter valid Email Address </span>
            </div>
            <div class="site-form-group">
                <label for="exampleInputEmail1">Contact Number</label>
                <input type="tel" class="form-control required" id="contact" name="tele" required maxlength="16" placeholder="Telephone">
                <span class="error" id="contactError" >Telephone Day can only contain numeric characters</span>
            </div>

            <div class="site-form-group">
                <label for="exampleInputEmail1">Address, Postcode or County <em>(Optional)</em></label>
                <input type="text" class="form-control required" id="exampleInputEmail1" name="location" maxlength="64" placeholder="Postcode or County">
            </div>

            <div class="site-form-group">
                <label for="exampleInputEmail1">Message, Question or Interested in?</label>
                <textarea class="form-control"  id="message" name="message" required maxlength="10000" rows="5"></textarea>
                <span class="error" id="messageError" >Messages can only contain alpha-numeric and selected characters</span>
            </div>
			
            <div class="site-form-group">
				<label>Mailing List:&nbsp;
					<input type="checkbox" name="gdpr" value="Yes" style="width:auto;" checked></label><br>
					I would like information from <?php echo htmlspecialchars(getCompanyName($prefs),ENT_QUOTES,'UTF-8') ; ?>. If you have previously agreed to us using your personal information, you may change your mind at any time by using the unsuscribe link on the bottom of emails or by writing to or emailing us at <?php echo htmlspecialchars(getEmail($prefs),ENT_QUOTES,'UTF-8') ; ?><br><br>
            </div>


            <?php 					  
             if( $prefs['prefCaptcha']=='Yes')
             {
                if($prefs['prefCaptchaVer']==2){ ?>
                    <div class="g-recaptcha required" id="recaptcha" data-sitekey="<?php echo $prefs['prefCaptchaSiteKey'] ; ?>"style="display: block;"></div>
                    <p  style="color:red;" id="error-recaptcha"></p>
                <?php 
                }

                if($prefs['prefCaptchaVer']==3) { ?>
                    <script src="https://www.google.com/recaptcha/api.js?render=<?php echo $prefs['prefCaptchaSiteKeyV3'] ; ?>"></script>
                      <script>
                      grecaptcha.ready(function() {
                          grecaptcha.execute('<?php echo $prefs['prefCaptchaSiteKeyV3'] ; ?>', {action: 'homepage'}).then(function(token) {
                             document.getElementById("captcha-token").value = token;
                          });
                      });
                      </script>
                <?php 
                }

                echo "<input type='hidden' class='form-control' name='prefCaptcha' value='yes'>";
             }
             else
             {
                echo "<input type='hidden' class='form-control' name='prefCaptcha' value='no'>";
             }
            ?>
            <p>
                <input class="submit btn btn-secondary" id="btn-validate" type="submit" value="Submit">
            </p>


        </form>


<style type="text/css">
	.error {
    color: red;
    font-size: 12px;
    display: none;
    font-weight: bold;
}
</style>
	
	
	<script src="/assets/vendor/jquery-validation/1.21.0/jquery.validate.min.js"></script>
	<script>
		$( '#btn-validate' ).click(function(){
		  var $captcha = $( '#recaptcha' ),
		      response = !$captcha.length || typeof grecaptcha === 'undefined' ? 'not-v2' : grecaptcha.getResponse();
		  
		  	if (response.length === 0) {		  
		    	$( '#error-recaptcha').text( "reCAPTCHA is mandatory" );
			    if( !$captcha.hasClass( "error" ) ){
			      $captcha.addClass( "error" );
			    }
			    $("#commentForm").submit(function(e){
					e.preventDefault();
				});
		  	}
		  	else{		  
				$("#commentForm").submit(function(e){
					e.currentTarget.submit();
				});
			}
		});
		$().ready(function() {
			// validate the comment form when it is submitted
			jQuery.validator.addMethod("fname", function(value, element) {
			  return this.optional(element) ||  /[^ 0-9]/.test(value);
			}, "Name can only contain alpha-numeric characters.");

			jQuery.validator.addMethod("fcompany", function(value, element) {
			  return this.optional(element) ||  /[^ 0-9]/.test(value);
			}, "Company can only contain alpha-numeric and selected characters.");

			jQuery.validator.addMethod("fmsg", function(value, element) {
			  return this.optional(element) ||  /[^ 0-9]/.test(value);
			}, "Messages can only contain alpha-numeric and selected characters.");

			jQuery.validator.addMethod("fnumber", function(value, element) {
			  return this.optional(element) ||  /^[ 0-9-+]+$/.test(value);
			}, "Telephone can only contain numeric characters and minimum 10 numbers.");

			$("#commentForm").validate({
			rules: {
				lastname: "required",
				realname: {
					required: true,
					minlength: 3,
					fname: true
				},
				Company: {
					required: true,
					fcompany:true
				},
				tele: {
					required: true,
					minlength: 10,
					fnumber: true
				},
				email: {
					required: true,
					email: true
				},
				dogname: {
					fname: true,
				},
				dogbreed: {
					fname: true,
				},
				dogage: {
					fname: true,
				},
				message: {
					fmsg:true
				},
				agree: "required"
			},
			messages: {
				//realname: "Name can only contain alpha-numeric characters.",
				//Company: "Company can only contain alpha-numeric and selected characters.",
				email: "Enter valid Email Address",
				//tele: "Telephone can only contain numeric characters and minimum 10 numbers.",
			}
		});
		});
	</script>

<!-- END contact-form.php -->