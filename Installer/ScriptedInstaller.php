<?php
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    protected function executeInstall()
    {
        global $db;
        if (!defined('TABLE_PRODUCTS_ADDITIONAL_IMAGES')) {
            define('TABLE_PRODUCTS_ADDITIONAL_IMAGES',
                (defined('DB_PREFIX') ? DB_PREFIX : '') . 'products_additional_images');
        }
        // Core table (Zen Cart 2.2+); create only if missing, never drop.
        $db->Execute("CREATE TABLE IF NOT EXISTS " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . " (
            id int(11) NOT NULL AUTO_INCREMENT,
            products_id int(11) NOT NULL,
            additional_image varchar(191) NOT NULL,
            sort_order int(11) DEFAULT 0,
            created_at timestamp NULL DEFAULT current_timestamp(),
            PRIMARY KEY (id),
            UNIQUE KEY idx_pid_img_zen (products_id, additional_image)
        ) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4");
        zen_deregister_admin_pages(['catalogJnsAdditionalImages']);
        zen_register_admin_page('catalogJnsAdditionalImages', 'BOX_CATALOG_JNS_ADDITIONAL_IMAGES',
            'FILENAME_JNS_ADDITIONAL_IMAGES', '', 'catalog', 'Y', 22);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)
            SELECT DISTINCT profile_id, 'catalogJnsAdditionalImages' FROM " . TABLE_ADMIN_PAGES_TO_PROFILES . "
            WHERE page_key = 'categoriesProductListing'");
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " (profile_id, page_key) VALUES (1, 'catalogJnsAdditionalImages')");
        parent::executeInstall();
    }

    protected function executeUpgrade($oldVersion)
    {
        // Idempotent: re-register pages / re-check schema, keep all data.
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }

    protected function executeUninstall()
    {
        // Image files and products_additional_images rows are kept.
        zen_deregister_admin_pages(['catalogJnsAdditionalImages']);
        parent::executeUninstall();
    }
}
