<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
define('FILENAME_ZENX_ADDITIONAL_IMAGES', 'zenx_additional_images');
// Legacy constant alias (pre-rename name) for companion plugins/templates.
if (!defined('FILENAME_JNS_ADDITIONAL_IMAGES')) define('FILENAME_JNS_ADDITIONAL_IMAGES', 'zenx_additional_images');
