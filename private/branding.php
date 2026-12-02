<?php
/** Plain spelling for titles/text alternatives; HTML wordmark for rendered text. */
function wc_brand_html(): string {return '<span class="wc-brand" style="font-variant:normal;text-transform:none;letter-spacing:normal;white-space:nowrap">w<span style="color:#8ac340;font-size:inherit">IT</span>eCanvas</span>';}
function wc_brand_text_html(string $escapedText): string {return str_replace('wITeCanvas',wc_brand_html(),$escapedText);}
