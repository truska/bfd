<?php

function loadPrefs($conn) {
    $prefs = [];
	$selectprefs = "SELECT `name`, `value` FROM `preferences` ORDER BY `prefCat` ";
	$queryprefs = db_query($conn,$selectprefs);
	while ($rowprefs = db_fetch_assoc($queryprefs) )
		{
			$prefs[$rowprefs["name"]] = $rowprefs["value"];
		}
		return $prefs;
	}

function getCompanyName($prefs) {
		return $prefs['prefCompanyName'];
	}
function getSiteName($prefs) {
		return $prefs['prefSiteName'];
	}
	
function  getAddressLong($prefs) {
    $prefsAddressLong = '';
	    
		if ($prefs['prefAddress1']){$prefsAddressLong = $prefsAddressLong  . $prefs['prefAddress1'];}
		if (($prefs['prefAddress2'] ?? '')){$prefsAddressLong = $prefsAddressLong . ", " . ($prefs['prefAddress2'] ?? '');}
		if ($prefs['prefTown']){$prefsAddressLong = $prefsAddressLong  . ", " . $prefs['prefTown'];}
		if ($prefs['prefCounty']){$prefsAddressLong = $prefsAddressLong  . ", " . $prefs['prefCounty'];}
		if ($prefs['prefCountry']){$prefsAddressLong = $prefsAddressLong  . ", " . $prefs['prefCountry'];}
		if ($prefs['prefPostcode']){$prefsAddressLong = $prefsAddressLong  . ", "   . $prefs['prefPostcode'];}

		return $prefsAddressLong;  
	}
function  getAddressShort($prefs) {
    $prefsAddressLong = '';
	    
		if ($prefs['prefAddress1']){$prefsAddressLong = $prefsAddressLong  . $prefs['prefAddress1'];}
		if (($prefs['prefAddress2'] ?? '')){$prefsAddressLong = $prefsAddressLong . "<br>" . ($prefs['prefAddress2'] ?? '');}
		if ($prefs['prefTown']){$prefsAddressLong = $prefsAddressLong  . "<br>" . $prefs['prefTown'];}
		if ($prefs['prefCounty']){$prefsAddressLong = $prefsAddressLong  . "<br>" . $prefs['prefCounty'];}
		if ($prefs['prefCountry']){$prefsAddressLong = $prefsAddressLong  . "<br>" . $prefs['prefCountry'];}
		if ($prefs['prefPostcode']){$prefsAddressLong = $prefsAddressLong  . "<br>"   . $prefs['prefPostcode'];}

		return $prefsAddressLong;  
	}
function  get2AddressShort($prefs) {
    $prefs2AddressLong = '';
	    
		if ($prefs['pref2Address1']){$prefs2AddressLong = $prefs2AddressLong  . $prefs['pref2Address1'];}
		if (($prefs['pref2Address2'] ?? '')){$prefs2AddressLong = $prefs2AddressLong . "<br>" . ($prefs['pref2Address2'] ?? '');}
		if ($prefs['pref2Town']){$prefs2AddressLong = $prefs2AddressLong  . "<br>" . $prefs['pref2Town'];}
		if ($prefs['pref2County']){$prefs2AddressLong = $prefs2AddressLong  . "<br>" . $prefs['pref2County'];}
		if ($prefs['pref2Country']){$prefs2AddressLong = $prefs2AddressLong  . "<br>" . $prefs['pref2Country'];}
		if ($prefs['pref2Postcode']){$prefs2AddressLong = $prefs2AddressLong  . "<br>"   . $prefs['pref2Postcode'];}

		return $prefs2AddressLong;  
	}
function getEmail($prefs) {
		return $prefs['prefEmail'];
	}
function getTel1($prefs) {
		return $prefs['prefTel1'];
	}
function getTel1Int($prefs) {
		return $prefs['prefTel1Int'];
	}
function getTel2($prefs) {
		return $prefs['prefTel2'];
	}
function getTel2Int($prefs) {
		return $prefs['prefTel2Int'];
	}
function getFax($prefs) {
		return $prefs['prefFax'];
	}
function getGoogleMap($prefs) {
		return $prefs['prefGoogleMap'];
	}
function getLogo($prefs) {
		return  $prefs['prefLogo'];
	}
function getTagline($prefs) {
		return $prefs['prefTagline'];
	}

// Shop Preferences
function loadShopPrefs($conn) {
    $prefshop = [];
	$selectshopprefs = "SELECT `name`, `value` FROM `preferences_shop` ORDER BY `prefCat` ";
	$queryshopprefs = db_query($conn,$selectshopprefs);
	while ($rowshopprefs = db_fetch_assoc($queryshopprefs) )
		{
			$prefshop[$rowshopprefs["name"]] = $rowshopprefs["value"];
		}
		return $prefshop;
	}

function loadShopText($conn) {
    $preftext = [];
	$selectshoptext = "SELECT `name`, `text` FROM `shoptext` ORDER BY `id` ";
	$queryshoptext = db_query($conn,$selectshoptext);
	while ($rowshoptext = db_fetch_assoc($queryshoptext) )
		{
			$preftext[$rowshoptext["name"]] = $rowshoptext["text"];
		}
		return $preftext;
	}
// Shop Modules
function loadModulePrefs($conn) {
    $prefmodule = [];
	$selectmoduleprefs = "SELECT `name`, `value` FROM `preferences_modules` ORDER BY `prefCat` ";
	$querymoduleprefs = db_query($conn,$selectmoduleprefs);
	while ($rowmoduleprefs = db_fetch_assoc($querymoduleprefs) )
		{
			$prefmodule[$rowmoduleprefs["name"]] = $rowmoduleprefs["value"];
		}
		return $prefmodule;
	}

/* General Functions*/

function valid_email($email) {
    return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function flipdate($dt, $seperator_in, $seperator_out)
	{
	return implode($seperator_out, array_reverse(explode($seperator_in, $dt)));
	}
