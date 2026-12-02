<?php
function wc_media_root(): string {return dirname(__DIR__,2).'/web/filestore/images/products';}
function wc_media_profiles(PDO $db): array {return wc_cart_query($db,'SELECT * FROM wc_media_profiles ORDER BY name')->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);}
/** Decode raster pixels, retain one original by content hash, and write only WebP derivatives. */
function wc_media_import(PDO $db,string $path,string $name,string $profile,?int $actor=null,?string $legacy=null): array {
    $profiles=wc_media_profiles($db);$config=$profile==='product'?['widths_json'=>wc_json(['xs'=>150,'sm'=>300,'md'=>600,'lg'=>1200]),'ratio_width'=>0,'ratio_height'=>0,'fit'=>'contain']:($profiles[$profile]??null);
    if(!$config)throw new InvalidArgumentException('Choose an image profile.');
    if(!is_file($path)||filesize($path)>20*1024*1024)throw new InvalidArgumentException('Choose an image up to 20 MB.');
    $info=@getimagesize($path);$mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);
    $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif','image/avif'=>'avif'];
    if(!$info||!isset($extensions[$mime])||$info[0]*$info[1]>24000000||$info[0]<1||$info[1]<1)throw new InvalidArgumentException('Use a JPEG, PNG, WebP, GIF or AVIF image up to 24 megapixels. Animated images use the first frame.');
    $limit=ini_get('memory_limit');$bytes=(int)$limit;if(str_ends_with(strtolower($limit),'g'))$bytes*=1024*1024*1024;elseif(str_ends_with(strtolower($limit),'m'))$bytes*=1024*1024;elseif(str_ends_with(strtolower($limit),'k'))$bytes*=1024;
    $largest=max(json_decode($config['widths_json'],true));$ratio=(int)$config['ratio_width']?((int)$config['ratio_height']/(int)$config['ratio_width']):($info[1]/$info[0]);
    $estimated=$info[0]*$info[1]*10+min($largest,$info[0])**2*$ratio*6+memory_get_usage(true)+16777216;
    if($bytes>0&&$estimated>$bytes)throw new InvalidArgumentException('This image is too large to process safely. Please reduce its pixel dimensions.');
    $source=@imagecreatefromstring(file_get_contents($path));if(!$source)throw new InvalidArgumentException('This image could not be decoded.');
    if($mime==='image/jpeg'&&function_exists('exif_read_data')){$exif=@exif_read_data($path);$orientation=(int)($exif['Orientation']??1);if(in_array($orientation,[2,4,5,7],true))imageflip($source,in_array($orientation,[4],true)?IMG_FLIP_VERTICAL:IMG_FLIP_HORIZONTAL);$angle=match($orientation){3=>180,5,6=>-90,7,8=>90,default=>0};if($angle){$rotated=imagerotate($source,$angle,0);imagedestroy($source);$source=$rotated;}}
    $hash=hash_file('sha256',$path);$root=wc_media_root();$original=$hash.'.'.$extensions[$mime];$base=bin2hex(random_bytes(16)).'.webp';$files=[];
    foreach(['original','xs','sm','md','lg'] as $dir)if(!is_dir($root.'/'.$dir)&&!mkdir($root.'/'.$dir,0770,true))throw new RuntimeException('Cannot create image directory.');
    if(!is_file($root.'/original/'.$original)&&!copy($path,$root.'/original/'.$original))throw new RuntimeException('Cannot preserve original.');
    $w=imagesx($source);$h=imagesy($source);$variants=[];
    try{
        foreach(json_decode($config['widths_json'],true,512,JSON_THROW_ON_ERROR) as $size=>$width){
            $width=min((int)$width,$w);$rw=(int)$config['ratio_width'];$rh=(int)$config['ratio_height'];$height=$rw&&$rh?(int)round($width*$rh/$rw):(int)round($width*$h/$w);$height=max(1,$height);
            $target=imagecreatetruecolor($width,$height);$white=imagecolorallocate($target,255,255,255);imagefill($target,0,0,$white);
            $scale=$config['fit']==='cover'?max($width/$w,$height/$h):min($width/$w,$height/$h);$dw=max(1,(int)round($w*$scale));$dh=max(1,(int)round($h*$scale));
            imagecopyresampled($target,$source,(int)(($width-$dw)/2),(int)(($height-$dh)/2),0,0,$dw,$dh,$w,$h);
            $file=$root.'/'.$size.'/'.$base;if(!imagewebp($target,$file,84)){imagedestroy($target);throw new RuntimeException('Could not generate WebP image.');}imagedestroy($target);$files[]=$file;$variants[$size]=['file'=>$base,'width'=>$width,'height'=>$height];
        }
        wc_cart_query($db,'INSERT INTO wc_media (profile,legacy_name,original_name,original_file,sha256,width,height,variants_json,created_by) VALUES (?,?,?,?,?,?,?,?,?)',[$profile,$legacy,mb_substr(basename($name),0,255),$original,$hash,$w,$h,wc_json($variants),$actor]);
        return ['id'=>(int)$db->lastInsertId(),'variants'=>$variants,'image'=>$base];
    }catch(Throwable $error){foreach($files as $file)@unlink($file);throw $error;}finally{imagedestroy($source);}
}
function wc_media_record(PDO $db,string $image): ?array {
    static $cache=[];$key=$image;if(isset($cache[$key]))return $cache[$key];
    $row=wc_cart_query($db,'SELECT * FROM wc_media WHERE legacy_name=? OR JSON_UNQUOTE(JSON_EXTRACT(variants_json,\'$.lg.file\'))=? ORDER BY id DESC LIMIT 1',[$image,$image])->fetch(PDO::FETCH_ASSOC);
    return $row?($cache[$key]=$row):null;
}
function wc_product_image_url(PDO $db,string $image,string $size='md'): string {
    $row=wc_media_record($db,$image);if($row){$v=json_decode($row['variants_json'],true);return '/filestore/images/products/'.$size.'/'.rawurlencode($v[$size]['file']);}
    $legacy=['xs'=>'small','sm'=>'small','md'=>'standard','lg'=>'large'][$size]??'standard';return '/filestore/images/products/'.$legacy.'/'.rawurlencode(basename($image));
}
function wc_product_image_tag(PDO $db,string $image,string $alt,string $class='img-fluid',string $sizes='(min-width: 768px) 50vw, 100vw',string $title=''): string {
    if(!in_array('img-fluid',preg_split('/\s+/',trim($class)),true))$class.=' img-fluid';
    $row=wc_media_record($db,$image);$extra='';if($row){$variants=json_decode($row['variants_json'],true);$set=[];foreach($variants as $size=>$v)$set[$v['width']]=wc_product_image_url($db,$image,$size).' '.$v['width'].'w';$extra=' srcset="'.wc_e(implode(', ',array_values($set))).'" sizes="'.wc_e($sizes).'" width="'.(int)$variants['md']['width'].'" height="'.(int)$variants['md']['height'].'"';}
    return '<img src="'.wc_e(wc_product_image_url($db,$image)).'"'.$extra.' class="'.wc_e($class).'" alt="'.wc_e($alt).'"'.($title!==''?' title="'.wc_e($title).'"':'').' loading="lazy" decoding="async">';
}
