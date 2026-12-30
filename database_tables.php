<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
/** products_additional_images is a core table from Zen Cart 2.2;
 *  on 2.0/2.1 the installer creates it and this defines the
 *  constant core does not provide yet. */
if (!defined('TABLE_PRODUCTS_ADDITIONAL_IMAGES')) {
    define('TABLE_PRODUCTS_ADDITIONAL_IMAGES', DB_PREFIX . 'products_additional_images');
}
