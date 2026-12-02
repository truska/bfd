<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/bootstrap.php';
$conn->beginTransaction();
try{
    $rows=wc_cart_query($conn,"SELECT g.id,g.productid,g.alttag,g.titletag,g.caption,p.name FROM `product-gallery` g JOIN products p ON p.id=g.productid WHERE p.id>0 AND TRIM(p.name)<>'' AND (TRIM(COALESCE(g.alttag,''))='' OR TRIM(COALESCE(g.titletag,''))='' OR TRIM(COALESCE(g.caption,''))='') FOR UPDATE")->fetchAll(PDO::FETCH_ASSOC);
    if($rows){$backup=__DIR__.'/gallery-metadata-before-'.gmdate('Ymd-His').'.json';file_put_contents($backup,json_encode($rows,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));}
    $counts=['alt'=>0,'title'=>0,'caption'=>0];
    foreach($rows as $row){
        $values=[];foreach(['alttag'=>'alt','titletag'=>'title','caption'=>'caption'] as $column=>$label){$value=$row[$column];if(trim((string)$value)===''){$value=$row['name'];$counts[$label]++;}$values[]=$value;}
        wc_cart_query($conn,'UPDATE `product-gallery` SET alttag=?,titletag=?,caption=? WHERE id=?',[...$values,$row['id']]);
    }
    if($rows)wc_audit($conn,null,'gallery.metadata_backfilled','catalogue','products',['images'=>count($rows),'fields'=>$counts]);
    $conn->commit();echo 'Updated '.count($rows).' images: '.$counts['alt'].' alt texts, '.$counts['title'].' titles and '.$counts['caption']." captions. Existing nonblank wording preserved.\n";
}catch(Throwable $error){if($conn->inTransaction())$conn->rollBack();throw $error;}
