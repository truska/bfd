<?php
/** Context comes from explicit on-site links, never guessed from referrer or primary section. */
function wc_product_browsing_section(PDO $db,mixed $value): ?int {
    if(!is_string($value)&&!is_int($value))return null;
    $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$id)return null;
    return wc_cart_query($db,"SELECT id FROM sections WHERE id=? AND showonweb='Yes'",[$id])->fetchColumn()!==false?(int)$id:null;
}
function wc_product_browsing_collection(PDO $db,mixed $value): ?int {
    if(!is_string($value)&&!is_int($value))return null;
    $id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if(!$id)return null;
    return wc_cart_query($db,"SELECT 1 FROM `sections-product` c JOIN products p ON p.id=c.product WHERE c.section=? AND c.showonweb='Yes' AND p.showonweb='Yes' AND p.archived_at IS NULL LIMIT 1",[$id])->fetchColumn()!==false?(int)$id:null;
}
function wc_product_recommendations(PDO $db,int $productId,?int $section,?int $collection=null): array {
    $manual=wc_cart_query($db,"SELECT p.* FROM `product-similar` r JOIN products p ON p.id=r.productid WHERE r.mainproductid=? AND r.showonweb='Yes' AND p.id<>? AND p.id>0 AND p.showonweb='Yes' AND p.archived_at IS NULL AND p.instock='Yes' ORDER BY r.sort,r.id",[$productId,$productId])->fetchAll(PDO::FETCH_ASSOC);
    $chosen=[];foreach($manual as $p){$chosen[(int)$p['id']]=$p;if(count($chosen)===4)break;}
    $section=wc_product_browsing_section($db,$section);
    $collection=$section===null?wc_product_browsing_collection($db,$collection):null;
    if(($section!==null||$collection!==null)&&count($chosen)<4){
        $exclude=array_values(array_unique([$productId,...array_keys($chosen)]));$placeholders=implode(',',array_fill(0,count($exclude),'?'));
        $membership=$section!==null?"SELECT 1 FROM `product-section` ps WHERE ps.productid=p.id AND ps.sectionid=? AND ps.showonweb='Yes'":"SELECT 1 FROM `sections-product` ps WHERE ps.product=p.id AND ps.section=? AND ps.showonweb='Yes'";
        $automatic=wc_cart_query($db,"SELECT p.* FROM products p WHERE p.id>0 AND p.id NOT IN ($placeholders) AND p.showonweb='Yes' AND p.archived_at IS NULL AND p.instock='Yes' AND EXISTS ($membership) ORDER BY RAND() LIMIT ".(4-count($chosen)),[...$exclude,$section??$collection])->fetchAll(PDO::FETCH_ASSOC);
        foreach($automatic as $p)$chosen[(int)$p['id']]=$p;
    }
    return array_values($chosen);
}
