<?php
if (!defined('IS_ADMIN_FLAG') && PHP_SAPI !== 'cli') { die('Illegal Access'); }
use Zencart\PluginSupport\ScriptedInstaller as ScriptedInstallBase;

class ScriptedInstaller extends ScriptedInstallBase
{
    /**
     * v1.0.1 rename migration. Releases up to v1.0.0 shipped under
     * the legacy plugin folder/identity named in $legacy below;
     * v1.0.1 ships as ZenxAdditionalImages with zenx_* names throughout.
     * Configuration keys and zenx_ tables did not change, so all
     * merchant settings and data carry over untouched. This moves
     * the legacy plugin registration history and admin-profile
     * access to the new names, removes the legacy registration and
     * admin page, and rewrites stored set_function/use_function
     * references that named legacy helpers. The legacy strings in
     * this one method are kept solely to find and migrate them.
     * After installing v1.0.1 the old plugin folder can be
     * deleted.
     */
    private function migrateRenamedPlugin(): void
    {
        global $db;
        $legacy = [
            'unique_key' => 'JnsAdditionalImages',
            'page_keys' => ['catalogJnsAdditionalImages' => 'catalogZenxAdditionalImages'],
            'stored_refs' => ['jns_ai_' => 'zenx_ai_', 'jns_additional_images' => 'zenx_additional_images', 'JnsAdditionalImages' => 'ZenxAdditionalImages'],
        ];
        $prefix = defined('DB_PREFIX') ? (string)DB_PREFIX : '';
        $tableExists = static function (string $table) use ($db): bool {
            $check = $db->Execute("SHOW TABLES LIKE '" . str_replace('_', '\\_', $table) . "'");
            return !$check->EOF;
        };
        $versionsTable = $prefix . 'plugin_control_versions';
        if ($tableExists($versionsTable)) {
            $db->Execute("UPDATE `" . $versionsTable . "` SET unique_key = 'ZenxAdditionalImages'"
                . " WHERE unique_key = '" . zen_db_input($legacy['unique_key']) . "'");
        }
        $pluginTable = defined('TABLE_PLUGIN_CONTROL')
            ? TABLE_PLUGIN_CONTROL
            : $prefix . 'plugin_control';
        if ($tableExists($pluginTable)) {
            $db->Execute("DELETE FROM `" . $pluginTable . "` WHERE unique_key = '"
                . zen_db_input($legacy['unique_key']) . "'");
        }
        $profilesTable = defined('TABLE_ADMIN_PAGES_TO_PROFILES')
            ? TABLE_ADMIN_PAGES_TO_PROFILES
            : $prefix . 'admin_pages_to_profiles';
        if ($tableExists($profilesTable)) {
            foreach ($legacy['page_keys'] as $oldKey => $newKey) {
                $db->Execute("INSERT IGNORE INTO `" . $profilesTable . "` (profile_id, page_key)"
                    . " SELECT profile_id, '" . zen_db_input($newKey) . "' FROM `" . $profilesTable . "`"
                    . " WHERE page_key = '" . zen_db_input($oldKey) . "'");
                $db->Execute("DELETE FROM `" . $profilesTable . "` WHERE page_key = '"
                    . zen_db_input($oldKey) . "'");
            }
        }
        if (function_exists('zen_deregister_admin_pages')) {
            zen_deregister_admin_pages(array_keys($legacy['page_keys']));
        }
        $configTable = defined('TABLE_CONFIGURATION')
            ? TABLE_CONFIGURATION
            : $prefix . 'configuration';
        if ($tableExists($configTable) && !empty($legacy['stored_refs'])) {
            $where = [];
            foreach (array_keys($legacy['stored_refs']) as $oldRef) {
                $where[] = "INSTR(set_function, '" . zen_db_input($oldRef) . "') > 0";
                $where[] = "INSTR(use_function, '" . zen_db_input($oldRef) . "') > 0";
            }
            $rows = $db->Execute("SELECT configuration_id, set_function, use_function FROM `"
                . $configTable . "` WHERE " . implode(' OR ', $where));
            while (!$rows->EOF) {
                $setFunction = str_replace(array_keys($legacy['stored_refs']),
                    array_values($legacy['stored_refs']), (string)($rows->fields['set_function'] ?? ''));
                $useFunction = str_replace(array_keys($legacy['stored_refs']),
                    array_values($legacy['stored_refs']), (string)($rows->fields['use_function'] ?? ''));
                $db->Execute("UPDATE `" . $configTable . "` SET set_function = '"
                    . zen_db_input($setFunction) . "', use_function = '"
                    . zen_db_input($useFunction) . "' WHERE configuration_id = "
                    . (int)$rows->fields['configuration_id']);
                $rows->MoveNext();
            }
        }
    }

    protected function executeInstall()
    {
        $this->migrateRenamedPlugin();
        global $db;
        if (!defined('TABLE_PRODUCTS_ADDITIONAL_IMAGES')) {
            define('TABLE_PRODUCTS_ADDITIONAL_IMAGES', DB_PREFIX . 'products_additional_images');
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
        zen_deregister_admin_pages(['catalogZenxAdditionalImages']);
        zen_register_admin_page('catalogZenxAdditionalImages', 'BOX_CATALOG_ZENX_ADDITIONAL_IMAGES',
            'FILENAME_ZENX_ADDITIONAL_IMAGES', '', 'catalog', 'Y', 22);
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES . " (profile_id, page_key)
            SELECT DISTINCT profile_id, 'catalogZenxAdditionalImages' FROM " . TABLE_ADMIN_PAGES_TO_PROFILES . "
            WHERE page_key = 'categoriesProductListing'");
        $db->Execute("INSERT IGNORE INTO " . TABLE_ADMIN_PAGES_TO_PROFILES
            . " (profile_id, page_key) VALUES (1, 'catalogZenxAdditionalImages')");
        parent::executeInstall();
    }


    protected function executeUpgrade($oldVersion = null)
    {
        // Rename release: migrate the pre-rename registration, then
        // run the idempotent install steps (settings/data preserved).
        $this->executeInstall();
        parent::executeUpgrade($oldVersion);
    }

    protected function executeUninstall()
    {
        // Image files and products_additional_images rows are kept.
        zen_deregister_admin_pages(['catalogZenxAdditionalImages']);
        parent::executeUninstall();
    }
}
