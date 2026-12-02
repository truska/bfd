<!-- START page-content.php - Flowers Theme # 2 -->
	<?php
		$selectcontent = "SELECT * FROM content WHERE page = ? AND showonweb = 'Yes' ORDER BY `order`";
		$querycontent = db_execute($conn, $selectcontent, [$rowpage['id']]);
		$num_rows = db_num_rows($querycontent);
		//echo "rows = " .$num_rows . "<br>";
		$contentcount = '1' ;
		while ($rowcontent = db_fetch_assoc($querycontent) )
		{
			//echo $rowcontent["title"] . " | " . $rowcontent["layout"] . "<br>" ;
			$selectcontentlayout = 'SELECT url FROM layout WHERE id = ?';
			$querycontentlayout = db_execute($conn, $selectcontentlayout, [$rowcontent['layout']]);
			$rowcontentlayout = db_fetch_assoc($querycontentlayout) ;

			//	echo $rowpage["title"] . " | " . $pageLayout . "<br>" ;
			//	echo $rowcontent["title"] . " | " . $rowcontent["layout"] . " | " . $rowcontentlayout["url"] . "<br>" ;
				$templateName = $rowcontentlayout['url'] ?? '';
                $templatePath = wc_storefront_template($templateName, 'content');
                if ($templatePath !== null) {
                    include $templatePath;
                } else {
                    error_log('Missing or invalid content template for layout ' . (int) $rowcontent['layout']);
                } 
			$contentcount ++ ;
		}
		?>
<!-- END page-content.php -->