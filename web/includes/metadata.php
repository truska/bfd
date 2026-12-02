<?php
// Metadata is plain text. Attribute/title contexts must escape stored CMS values.
$metaTitle=$rowpage['titletag'] ?: ($rowpage['name'] ?: ($prefs['prefDefaultPageTitle'] ?? ''));
if (($segs[0] ?? '') === 'blog') {
    $metaBlog=db_fetch_assoc(db_execute($conn,"SELECT name FROM blog WHERE id=? AND showonweb='Yes'",[(int)($segs[2]??0)]));
    $metaTitle=($metaBlog['name']??'').' | Robin Bates Dog Training | Northern Ireland';
}
$metaDescription=$rowpage['metadescription'] ?: ($prefs['prefDefaultMetaDescription']??'');
$metaKeywords=$rowpage['metakeywords'] ?: ($prefs['prefDefaultMetaKeywords']??'');
?>
<title><?=wc_e($metaTitle)?></title>
<meta name="description" content="<?=wc_e($metaDescription)?>">
<meta name="keywords" content="<?=wc_e($metaKeywords)?>">
<meta name="language" content="en-uk">
<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
<meta name="revisit-after" content="30">
<meta name="author" content="<?=wc_e(getCompanyName($prefs))?>">
<meta name="copyright" content="<?=wc_e(getCompanyName($prefs))?>">
<meta name="document-rights" content="Copyrighted Work">
<meta name="document-rating" content="Safe for Kids">
<meta name="document-type" content="Public">
<meta name="document-class" content="Completed">
<meta name="document-distribution" content="Global">
<meta name="googlebot" content="noindex, nofollow, noarchive, nosnippet">
