<?php
$recommendationSection=wc_product_browsing_section($conn,$_GET['section']??null);
$recommendationCollection=$recommendationSection===null?wc_product_browsing_collection($conn,$_GET['collection']??null):null;
$recommendationQuery=$recommendationSection!==null?'?section='.$recommendationSection:($recommendationCollection!==null?'?collection='.$recommendationCollection:'');
$recommendations=wc_product_recommendations($conn,(int)$rowproduct['id'],$recommendationSection,$recommendationCollection);
if(!$recommendations)return;
?>
<div class="quickbuy"><div class="container"><div class="row" data-similar-products>
<div class="col-12"><h3><?=wc_e($quickbuyheading?:'Similar Products')?></h3></div>
<?php foreach($recommendations as $recommended):$href='/product/'.rawurlencode(pathinfo($recommended['image'],PATHINFO_FILENAME)?:'item').'/'.(int)$recommended['id'].$recommendationQuery; ?>
<div class="col-md-3 col-6 pb-3" data-similar-product="<?=(int)$recommended['id']?>"><div class="card" style="width:15rem;max-width:100%"><a href="<?=wc_e($baseURL.$href)?>"><?=wc_product_image_tag($conn,$recommended['image'],$recommended['shorttext']?:$recommended['name'],'card-img-top','(min-width: 768px) 240px, 50vw')?><div class="card-body"><h5 class="card-title"><span style="font-size:14px"><?=wc_e($recommended['name'])?></span><br><span style="font-size:14px">from</span> £<?=wc_e(number_format((float)$recommended['price'],2))?></h5></div></a></div></div>
<?php endforeach; ?></div></div></div>
