<!-- START google.php -->
<!-- Global site tag (gtag.js) - Google Ads: 934099153 - Google Analytics -->
<?php
if ($prefs['prefGoogleAnalyticsOn'] == 'Yes')
{
	if ($prefs['prefGoogleAnalyticsCode'] )
	{
?>
<!-- Global site tag (gtag.js) - Google Analytics -->
<script async src="https://www.googletagmanager.com/gtag/js?id=UA-47965001-1"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'UA-47965001-1');
</script>


<script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo $prefs['prefGoogleAnalyticsCode'] ; ?>"></script>
<script>
  	window.dataLayer = window.dataLayer || [];
  	function gtag(){dataLayer.push(arguments);}
  	gtag('js', new Date());

  	gtag('config', '<?php echo $prefs['prefGoogleAnalyticsCode'] ; ?>');
</script>

<!--Phone snippet -->
<script> 
	gtag('config', '<?php echo $prefs['prefGoogleAnalyticsCode'] ; ?>/D7uQCMXh92oQ0fG0vQM', { 'phone_conversion_number': '028 9077 7112' });
</script> 

<?php
	}
}
?>

<!-- NOTES
old GA TAg: UA-47965001-1 -->

<!-- END google.php -->
