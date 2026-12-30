<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
$define = [
    'BOX_CATALOG_ZENX_ADDITIONAL_IMAGES' => 'zenX Additional Images',
];
$define['BOX_CATALOG_JNS_ADDITIONAL_IMAGES'] = 'zenX Additional Images'; // legacy language-key alias
return $define;
