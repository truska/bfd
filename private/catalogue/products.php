<?php
/** Checked field registry; legacy CMS metadata supplies labels and order, never executable SQL. */
function wc_product_fields(PDO $db): array {
    $fields=['name'=>['label'=>'Product Name','type'=>'text','max'=>64,'required'=>true],'ref'=>['label'=>'Product Reference','type'=>'text','max'=>16,'required'=>true],'price'=>['label'=>'Price (£)','type'=>'money','required'=>true],'saleprice'=>['label'=>'Sale Price (£)','type'=>'money','required'=>false],'model'=>['label'=>'Product Type','type'=>'model','required'=>true],'section'=>['label'=>'Primary Section','type'=>'section','required'=>true],'shorttext'=>['label'=>'Short Description / Image Alt Text','type'=>'text','max'=>512,'required'=>false],'text'=>['label'=>'Description','type'=>'html','max'=>100000,'required'=>true],'showonweb'=>['label'=>'Show on Web','type'=>'yesno','required'=>true],'out_of_stock'=>['label'=>'Out of Stock','type'=>'yesno','required'=>true]];
    $rows=wc_cart_query($db,"SELECT name,label FROM cms_form_field WHERE form=(SELECT id FROM cms_form WHERE name='products' LIMIT 1) AND showonweb='Yes' ORDER BY `order`,id")->fetchAll(PDO::FETCH_ASSOC);$ordered=[];
    foreach($rows as $row)if(isset($fields[$row['name']])){$f=$fields[$row['name']];if(trim($row['label'])!=='')$f['label']=$row['label'];$ordered[$row['name']]=$f;}
    $ordered+=$fields;
    $ordered['shorttext']['label']='Short Listing Description';
    $ordered['model']['label']='Purchase Option Layout';
    $ordered['section']['label']='Primary Section';
    foreach(['ref'=>280,'price'=>180,'saleprice'=>180,'out_of_stock'=>160,'showonweb'=>160,'section'=>360] as $name=>$width)$ordered[$name]['max_width']=$width;
    return $ordered;
}
function wc_product_html(string $value): string {
    $html=strip_tags($value,'<p><br><strong><b><em><i><ul><ol><li><h2><h3><h4><blockquote><a>');
    if(trim($html)==='')return '';
    $doc=new DOMDocument();$old=libxml_use_internal_errors(true);$doc->loadHTML('<?xml encoding="UTF-8"><div>'.$html.'</div>',LIBXML_HTML_NOIMPLIED|LIBXML_HTML_NODEFDTD);libxml_clear_errors();libxml_use_internal_errors($old);
    foreach($doc->getElementsByTagName('*') as $element){$href=$element->tagName==='a'?$element->getAttribute('href'):'';foreach(iterator_to_array($element->attributes) as $attribute)$element->removeAttribute($attribute->name);if($href!==''&&preg_match('~^(https?://|mailto:|/(?!/))~i',$href))$element->setAttribute('href',$href);}
    $wrapper=$doc->getElementsByTagName('div')->item(0);$result='';if($wrapper)foreach($wrapper->childNodes as $child)$result.=$doc->saveHTML($child);return $result;
}
function wc_product_get(PDO $db,int $id): ?array {return wc_cart_query($db,'SELECT * FROM products WHERE id=? AND archived_at IS NULL',[$id])->fetch(PDO::FETCH_ASSOC)?:null;}
function wc_product_save(PDO $db,array $input,int $actor,?int $id=null): int {
    $stored=$id?wc_product_get($db,$id):null;
    if($id&&!$stored)throw new InvalidArgumentException('Product not found.');
    // Purchase layout is internal configuration, never changed by the ordinary product form.
    $input['model']=(string)($stored['model']??'1');
    $data=[];
    foreach(wc_product_fields($db) as $name=>$field){$value=$input[$name]??'';if(!is_string($value))throw new InvalidArgumentException('Please check '.$field['label'].'.');$value=trim($value);if(($field['required']&&$value==='')||mb_strlen($value)>($field['max']??512))throw new InvalidArgumentException('Please check '.$field['label'].'.');
        if($field['type']==='money'){if($value===''&&!$field['required']){$data[$name]=null;continue;}if(!preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D',$value))throw new InvalidArgumentException('Prices must be between £0.00 and £999.99.');$value=wc_cart_decimal(wc_cart_money($value));}
        if($field['type']==='yesno'&&!in_array($value,['Yes','No'],true))throw new InvalidArgumentException('Choose Yes or No.');
        if($field['type']==='model'&&!in_array($value,['1','2','3','99'],true))throw new InvalidArgumentException('Choose a valid product type.');
        if($field['type']==='section'&&!wc_cart_query($db,'SELECT COUNT(*) FROM sections WHERE id=?',[$value])->fetchColumn())throw new InvalidArgumentException('Choose a valid section.');
        if($field['type']==='html')$value=wc_product_html($value);
        if($field['type']==='text')$value=strip_tags($value);
        if($field['required']&&trim(strip_tags($value))==='')throw new InvalidArgumentException('Please check '.$field['label'].'.');
        $data[$name]=$value;
    }
    $data['instock']=$data['out_of_stock']==='Yes'?'No':'Yes';unset($data['out_of_stock']);
    $sections=$input['sections']??[];if(!is_array($sections)||count($sections)>100)throw new InvalidArgumentException('Check the selected sections.');foreach($sections as $sectionValue)if(!is_string($sectionValue)||!ctype_digit($sectionValue))throw new InvalidArgumentException('Check the selected sections.');$sections=array_unique(array_merge([(int)$data['section']],array_map('intval',$sections)));
    foreach($sections as $section)if(!wc_cart_query($db,'SELECT COUNT(*) FROM sections WHERE id=?',[$section])->fetchColumn())throw new InvalidArgumentException('A selected section does not exist.');
    $db->beginTransaction();
    try{
        $before=$id?wc_cart_query($db,'SELECT * FROM products WHERE id=? AND archived_at IS NULL FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC):null;
        if($id&&!$before)throw new InvalidArgumentException('Product not found.');
        if($before&&(int)($input['version']??0)!==(int)$before['catalogue_version'])throw new InvalidArgumentException('This product was changed by another editor. Reload it before saving.');
        if(wc_cart_query($db,'SELECT id FROM products WHERE ref=? AND id<>?',[$data['ref'],$id??0])->fetchColumn())throw new InvalidArgumentException('That product reference is already in use.');
        if($id){$sets=[];foreach($data as $key=>$value)$sets[]='`'.$key.'`=?';wc_cart_query($db,'UPDATE products SET '.implode(',',$sets).',catalogue_version=catalogue_version+1,modified=UTC_TIMESTAMP() WHERE id=?',[...array_values($data),$id]);}
        else{$data+=['image'=>'','sectiontext'=>'','colour'=>'','year'=>0,'reg'=>'','miles'=>0,'hp'=>'','fuel'=>'','transmission'=>'','contact'=>0,'weight'=>0,'manuf'=>0];wc_cart_query($db,'INSERT INTO products (`'.implode('`,`',array_keys($data)).'`) VALUES ('.implode(',',array_fill(0,count($data),'?')).')',array_values($data));$id=(int)$db->lastInsertId();}
        wc_cart_query($db,"UPDATE `product-section` SET showonweb='No' WHERE productid=?",[$id]);
        foreach($sections as $section){$existing=wc_cart_query($db,'SELECT id FROM `product-section` WHERE productid=? AND sectionid=? LIMIT 1',[$id,$section])->fetchColumn();if($existing)wc_cart_query($db,"UPDATE `product-section` SET showonweb='Yes' WHERE id=?",[$existing]);else wc_cart_query($db,"INSERT INTO `product-section` (sectionid,productid,image,sort,showonweb) VALUES (?,?,0,5,'Yes')",[$section,$id]);}
        wc_audit($db,$actor,$before?'product.updated':'product.created','product',(string)$id,['fields'=>array_keys($data),'sections'=>$sections]);$db->commit();return $id;
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
function wc_product_visibility(PDO $db,int $id,string $action,int $actor): void {
    if(!in_array($action,['hide','show','archive'],true))throw new InvalidArgumentException('Invalid product action.');
    $db->beginTransaction();try{$p=wc_cart_query($db,'SELECT * FROM products WHERE id=? AND archived_at IS NULL FOR UPDATE',[$id])->fetch(PDO::FETCH_ASSOC);if(!$p)throw new InvalidArgumentException('Product not found.');wc_cart_query($db,"UPDATE products SET showonweb=?,archived_at=".($action==='archive'?'UTC_TIMESTAMP()':'NULL').",catalogue_version=catalogue_version+1,modified=UTC_TIMESTAMP() WHERE id=?",[$action==='show'?'Yes':'No',$id]);wc_audit($db,$actor,'product.'.$action,'product',(string)$id);$db->commit();}catch(Throwable $error){$db->rollBack();throw $error;}
}
/** Small reusable renderer shared by metadata-defined catalogue forms. */
function wc_catalogue_field(string $name,array $definition,string $value,array $options=[]): void {
    echo '<div class="mb-3"'.(isset($definition['max_width'])?' style="width:100%;max-width:'.(int)$definition['max_width'].'px"':'').'><label class="form-label d-block" for="field-'.wc_e($name).'">'.wc_e($definition['label']).'</label>';$common=' id="field-'.wc_e($name).'" name="'.wc_e($name).'" class="form-control"'.(!empty($definition['required'])?' required':'').(!empty($definition['form'])?' form="'.wc_e($definition['form']).'"':'');
    if($options){echo '<select'.$common.'>';foreach($options as $key=>$label)echo '<option value="'.wc_e($key).'"'.((string)$key===$value?' selected':'').'>'.wc_e($label).'</option>';echo '</select>';}
    elseif($definition['type']==='html'){echo '<textarea'.$common.' data-richtext rows="8" maxlength="100000">'.wc_e($value).'</textarea><p class="small text-muted mt-1">Use the editor for paragraphs, headings, bold, italic, lists and links.</p>';}
    else echo '<input'.$common.' type="'.($definition['type']==='money'?'number':'text').'"'.($definition['type']==='money'?' min="0" max="999.99" step="0.01"':' maxlength="'.(int)($definition['max']??512).'"').' value="'.wc_e($value).'">';echo '</div>';
}

function wc_product_attach_media(PDO $db,int $productId,int $mediaId,int $actor): void {
    $db->beginTransaction();try{
        $product=wc_cart_query($db,'SELECT * FROM products WHERE id=? AND archived_at IS NULL FOR UPDATE',[$productId])->fetch(PDO::FETCH_ASSOC);
        $media=wc_cart_query($db,"SELECT * FROM wc_media WHERE id=? AND profile='product'",[$mediaId])->fetch(PDO::FETCH_ASSOC);
        if(!$product||!$media)throw new InvalidArgumentException('Choose a valid product and product image.');
        $image=json_decode($media['variants_json'],true)['lg']['file'];
        $existing=wc_cart_query($db,'SELECT id FROM `product-gallery` WHERE productid=? AND media_id=?',[$productId,$mediaId])->fetchColumn();
        if(!$existing){
            $sort=(int)wc_cart_query($db,'SELECT COALESCE(MAX(sort),0)+1 FROM `product-gallery` WHERE productid=?',[$productId])->fetchColumn();
            wc_cart_query($db,"INSERT INTO `product-gallery` (image,productid,sort,alttag,titletag,caption,showonweb,media_id) VALUES (?,?,?,?,?,?,'Yes',?)",[$image,$productId,$sort,$product['name'],$product['name'],$product['name'],$mediaId]);
        }
        else wc_cart_query($db,"UPDATE `product-gallery` SET showonweb='Yes',alttag=CASE WHEN TRIM(COALESCE(alttag,''))='' THEN ? ELSE alttag END,titletag=CASE WHEN TRIM(COALESCE(titletag,''))='' THEN ? ELSE titletag END,caption=CASE WHEN TRIM(COALESCE(caption,''))='' THEN ? ELSE caption END WHERE id=? AND productid=?",[$product['name'],$product['name'],$product['name'],$existing,$productId]);
        $cover=wc_cart_query($db,"SELECT image FROM `product-gallery` WHERE productid=? AND showonweb='Yes' ORDER BY sort,id LIMIT 1",[$productId])->fetchColumn();
        wc_cart_query($db,'UPDATE products SET image=?,catalogue_version=catalogue_version+1 WHERE id=?',[$cover===false?'':$cover,$productId]);
        wc_audit($db,$actor,'product.image_added','product',(string)$productId,['media_id'=>$mediaId]);$db->commit();
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
function wc_product_save_gallery(PDO $db,int $productId,array $input,int $actor): void {
    $db->beginTransaction();try{
        if(!wc_cart_query($db,'SELECT id FROM products WHERE id=? AND archived_at IS NULL FOR UPDATE',[$productId])->fetchColumn())throw new InvalidArgumentException('Product not found.');
        $rows=wc_cart_query($db,'SELECT * FROM `product-gallery` WHERE productid=?',[$productId])->fetchAll(PDO::FETCH_ASSOC);
        $main=null;$updates=[];
        foreach($rows as $row){$entry=$input['gallery'][$row['id']]??[];if(!is_array($entry))throw new InvalidArgumentException('Check gallery details.');$alt=$entry['alt']??'';$title=$entry['title']??'';if(!is_string($alt)||!is_string($title)||mb_strlen($alt)>64||mb_strlen($title)>64)throw new InvalidArgumentException('Image descriptions must be 64 characters or fewer.');$visible=isset($entry['visible'])?'Yes':'No';$sort=filter_var($entry['sort']??5,FILTER_VALIDATE_INT,['options'=>['min_range'=>0,'max_range'=>9999]]);if($sort===false)throw new InvalidArgumentException('Check image sort order.');$caption=$entry['caption']??($row['caption']??'');if(!is_string($caption)||mb_strlen($caption)>2000)throw new InvalidArgumentException('Captions must be 2,000 characters or fewer.');$updates[]=[$sort,trim($alt),trim($title),trim($caption),$visible,$row['id'],$productId];}

        foreach($updates as $update)wc_cart_query($db,'UPDATE `product-gallery` SET sort=?,alttag=?,titletag=?,caption=?,showonweb=? WHERE id=? AND productid=?',$update);
        $main=wc_cart_query($db,"SELECT image FROM `product-gallery` WHERE productid=? AND showonweb='Yes' ORDER BY sort,id LIMIT 1",[$productId])->fetchColumn();
        wc_cart_query($db,'UPDATE products SET image=?,catalogue_version=catalogue_version+1 WHERE id=?',[$main===false?'':$main,$productId]);
        wc_audit($db,$actor,'product.gallery_updated','product',(string)$productId);$db->commit();
    }catch(Throwable $error){if($db->inTransaction())$db->rollBack();throw $error;}
}
