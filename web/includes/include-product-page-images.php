<?php
$gallery=wc_cart_query($conn,"SELECT * FROM `product-gallery` WHERE productid=? AND showonweb='Yes' ORDER BY sort,id",[(int)$rowproduct['id']])->fetchAll(PDO::FETCH_ASSOC);
$main=$gallery[0]??null;
if($main): ?>
<div class="product-gallery">
<a href="<?=wc_e(wc_product_image_url($conn,$main['image'],'lg'))?>" class="MagicZoom" data-options="zoomMode: magnifier; cssClass: mz-square;" id="flowers" title="<?=wc_e(wc_e(($main['caption']??'')?:($main['titletag']?:$rowproduct['name'])))?>"><?=wc_product_image_tag($conn,$main['image'],$main['alttag']?:$rowproduct['name'],'img-fluid','(min-width: 768px) 50vw, 100vw',$main['titletag']??'')?></a>
<?php if(count($gallery)>1): ?><div class="row thumbnails"><?php foreach($gallery as $image): ?><div class="col-3"><a data-zoom-id="flowers" title="<?=wc_e(wc_e(($image['caption']??'')?:($image['titletag']?:$rowproduct['name'])))?>" href="<?=wc_e(wc_product_image_url($conn,$image['image'],'lg'))?>" data-image="<?=wc_e(wc_product_image_url($conn,$image['image'],'md'))?>"><?=wc_product_image_tag($conn,$image['image'],$image['alttag']?:$rowproduct['name'],'img-fluid','(min-width: 768px) 12vw, 25vw',$image['titletag']??'')?></a></div><?php endforeach; ?></div><?php endif; ?>
</div>
<?php endif; ?>
