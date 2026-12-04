<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__,2).'/private/search-indexing.php';
// Render plain metadata with hostile fixture values; no database or real CMS writes.
function wc_e($v):string{return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function getCompanyName($prefs):string{return $prefs['company'];}
$payload='\'"><script>alert(1)</script><svg onload=alert(1)>';
$rowpage=['titletag'=>$payload,'name'=>'Name','metadescription'=>$payload,'metakeywords'=>$payload];
$prefs=['company'=>$payload];$segs=['flowers-by-reids'];
ob_start();require dirname(__DIR__).'/includes/metadata.php';$html=ob_get_clean();
if(str_contains($html,'<script>')||str_contains($html,'<svg')||substr_count($html,wc_e($payload))!==5)throw new RuntimeException('Metadata escaping failed');
echo "PASS plain title, description, keywords and company metadata reject stored markup/attribute injection.\n";
