<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
// Import allowlisted application code into this host's separate Git checkout.
$root=dirname(__DIR__,2);$destination=$root.'/private/source-repository/bfd';
if(!is_dir($destination.'/.git'))throw new RuntimeException('Initialize the source checkout first.');
$pipes=[];$process=proc_open(['git','-C',$destination,'status','--porcelain'],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
if(!is_resource($process))throw new RuntimeException('Cannot inspect destination Git state.');
$status=stream_get_contents($pipes[1]);$errors=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);
if(proc_close($process)!==0||$status!=='')throw new RuntimeException('Destination must be a clean Git checkout before importing code.');
ob_start();require __DIR__.'/release-inventory.php';$inventory=json_decode(ob_get_clean(),true,512,JSON_THROW_ON_ERROR);
$count=0;
foreach($inventory['files'] as $relative=>$details){
 $source=$root.'/'.$relative;$target=$destination.'/'.$relative;
 if(!hash_equals($details['sha256'],hash_file('sha256',$source)))throw new RuntimeException('Source changed during inventory: '.$relative);
 if(is_file($target)&&hash_equals($details['sha256'],hash_file('sha256',$target)))continue;
 if(!is_dir(dirname($target))&&!mkdir(dirname($target),0700,true))throw new RuntimeException('Cannot create destination directory.');
 if(!copy($source,$target))throw new RuntimeException('Cannot copy source: '.$relative);$count++;
}
foreach(['.gitignore','AGENTS.md'] as $name)if(!copy($root.'/web/'.$name,$destination.'/web/'.$name))throw new RuntimeException('Cannot copy project rules.');
ob_start();require __DIR__.'/git-allowlist.php';$ignore=ob_get_clean();
if(file_put_contents($destination.'/.gitignore',$ignore)===false)throw new RuntimeException('Cannot update source allowlist.');
echo 'Imported '.$count." changed allowlisted files. Review Git diffs before committing. Deletions require explicit review.\n";
