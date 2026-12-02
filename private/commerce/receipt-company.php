<?php
/** Company identity from shared preferences; omit unset or blank values. */
function wc_receipt_company_lines(PDO $db): array {
    $prefs=$db->query('SELECT name,value FROM preferences')->fetchAll(PDO::FETCH_KEY_PAIR);
    $lines=[];
    foreach(['prefCompanyName','prefAddress1','prefAddress2','prefTown','prefCounty','prefPostcode','prefCountry'] as $key){$value=trim((string)($prefs[$key]??''));if($value!=='')$lines[]=$value;}
    foreach(['prefCompanyNo'=>'Company Number','prefVATNo'=>'VAT Number','prefTel1'=>'Telephone','prefEmail'=>'Email'] as $key=>$label){$value=trim((string)($prefs[$key]??''));if($value!=='')$lines[]=$label.': '.$value;}
    return $lines;
}
