<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
// Generate the root .gitignore from the reviewed candidate source inventory.
ob_start();require __DIR__.'/release-inventory.php';$inventory=json_decode(ob_get_clean(),true,512,JSON_THROW_ON_ERROR);
$files=array_keys($inventory['files']);
$files=[...$files,'.gitignore','README.md','web/.gitignore','web/AGENTS.md'];
$directories=[];
foreach($files as $file){
 if(preg_match('/[\r\n!#*?\[\]\\\\]/',$file))throw new RuntimeException('Unsupported Git allowlist path');
 $parent=dirname($file);
 while($parent!=='.'){$directories[$parent]=true;$parent=dirname($parent);}
}
$directories=array_keys($directories);usort($directories,static fn($a,$b)=>substr_count($a,'/')<=>substr_count($b,'/') ?: strcmp($a,$b));
sort($files);
echo "# Generated explicit source allowlist. Everything else stays untracked.\n# Refresh: php8.4 private/deployment/git-allowlist.php > .gitignore\n*\n";
foreach($directories as $directory)echo '!/'.$directory."/\n";
foreach(array_unique($files) as $file)echo '!/'.$file."\n";
