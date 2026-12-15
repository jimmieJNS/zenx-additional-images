<?php
define('FILENAME_JNS_ADDITIONAL_IMAGES', 'jns_additional_images');
if (!defined('TABLE_PRODUCTS_ADDITIONAL_IMAGES')) {
    define('TABLE_PRODUCTS_ADDITIONAL_IMAGES',
        (defined('DB_PREFIX') ? DB_PREFIX : '') . 'products_additional_images');
}
