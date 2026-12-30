<?php
/** Adds an Additional Images button to each product row in
 *  Catalog > Categories/Products, opening the gallery manager
 *  with that product already loaded (pID).
 */
if (!defined('IS_ADMIN_FLAG')) { die('Illegal Access'); }

class zcObserverZenxAdditionalImages extends base
{
    public function __construct()
    {
        $this->attach($this, ['NOTIFY_ADMIN_PROD_LISTING_ADD_ACTION_ICONS']);
    }

    public function update(&$class, $eventID, $p1, &$extraActionButtons)
    {
        if ($eventID !== 'NOTIFY_ADMIN_PROD_LISTING_ADD_ACTION_ICONS') return;
        // Category rows fire the same event with a category set; product
        // rows (zenX hook in category_product_listing.php) set it null.
        if (!is_array($p1) || !empty($p1['category']) || empty($p1['product'])) return;
        $product = $p1['product'];
        $productsId = is_array($product)
            ? (int)($product['products_id'] ?? 0)
            : (int)($product->products_id ?? 0);
        if ($productsId <= 0) return;
        $filename = defined('FILENAME_ZENX_ADDITIONAL_IMAGES')
            ? FILENAME_ZENX_ADDITIONAL_IMAGES : 'zenx_additional_images';
        // Stacked-images glyph + its own class, distinct from the
        // single-image Image Handler button beside it (v1.0.4: the
        // shared fa-image/btn-imagehandler identity made the two
        // buttons indistinguishable and the Additional Images
        // button appeared missing in the listing action row).
        // Direct glyph: zen_icon() has no 'images' entry in its
        // icon map (returns ''), so do not route through it.
        // Count DB gallery rows PLUS legacy filename images
        // (main_01.jpg ...), the same set the manager shows/imports.
        // DB-only counting left LX105/LX103/LX110 dashed with
        // "No additional images" while _01.jpg sat on disk (Dec 27).
        $addCount = 0;
        $legacyCount = 0;
        try {
            global $db;
            if (isset($db)) {
                $prefix = defined('DB_PREFIX') ? DB_PREFIX : '';
                $productsTable = defined('TABLE_PRODUCTS') ? TABLE_PRODUCTS : $prefix . 'products';
                $addTable = defined('TABLE_PRODUCTS_ADDITIONAL_IMAGES')
                    ? TABLE_PRODUCTS_ADDITIONAL_IMAGES : $prefix . 'products_additional_images';
                $main = '';
                $q = $db->Execute("SELECT products_image FROM " . $productsTable
                    . " WHERE products_id = " . $productsId . " LIMIT 1");
                if (!$q->EOF) $main = trim((string)($q->fields['products_image'] ?? ''));
                $known = [];
                $like = str_replace(['\\', '_', '%'], ['\\\\', '\\_', '\\%'], $addTable);
                $exists = $db->Execute("SHOW TABLES LIKE '" . zen_db_input($like) . "'");
                if (!$exists->EOF) {
                    $q = $db->Execute("SELECT additional_image FROM " . $addTable
                        . " WHERE products_id = " . $productsId);
                    while (!$q->EOF) { $known[] = (string)$q->fields['additional_image']; $q->MoveNext(); }
                }
                if ($main !== '') {
                    $base = preg_replace('/\.[^.]+$/', '', $main);
                    $ext = pathinfo($main, PATHINFO_EXTENSION);
                    $imagesDir = (defined('DIR_FS_CATALOG') ? DIR_FS_CATALOG : '')
                        . (defined('DIR_WS_IMAGES') ? DIR_WS_IMAGES : 'images/');
                    if ($ext !== '' && $imagesDir !== '') {
                        for ($i = 1; $i <= 30; $i++) {
                            $candidate = $base . '_' . sprintf('%02d', $i) . '.' . $ext;
                            if (!in_array($candidate, $known, true)
                                && file_exists($imagesDir . $candidate)) {
                                $legacyCount++;
                            }
                        }
                    }
                }
                $addCount = count($known) + $legacyCount;
            }
        } catch (Throwable $e) {
            $addCount = 0; $legacyCount = 0;
        }
        $stateClass = $addCount > 0 ? ' zenx-state-on' : ' zenx-state-off';
        $title = $addCount > 0
            ? 'Additional images (' . $addCount
                . ($legacyCount ? ', ' . $legacyCount . ' by filename' : '')
                . ') - click to manage'
            : 'No additional images - click to add';
        $icon = '<i class="fa-solid fa-images fa-lg" aria-hidden="true"></i>';
        // zen_href_link() already returns an HTML-escaped URL (&amp;);
        // output it unescaped like the neighboring action buttons, or
        // the browser sees a literal &amp; and pID never arrives.
        $extraActionButtons .= '<a href="'
            . zen_href_link($filename, 'pID=' . $productsId)
            . '" class="btn btn-sm btn-default btn-additional-images zenx-additional-images-btn'
            . $stateClass . '" role="button"'
            . ' title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8')
            . '" aria-label="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '">'
            . $icon . '</a>';
    }
}

// Legacy class-name alias so companion plugins/templates that
// still reference the pre-rename name keep working.
if (!class_exists('zcObserverJnsAdditionalImages', false)) {
    class_alias('zcObserverZenxAdditionalImages', 'zcObserverJnsAdditionalImages');
}
