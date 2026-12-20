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
        $icon = function_exists('zen_icon')
            ? zen_icon('image', '', 'lg', hidden: true)
            : '<i class="fa-solid fa-image fa-lg" aria-hidden="true"></i>';
        // zen_href_link() already returns an HTML-escaped URL (&amp;);
        // output it unescaped like the neighboring action buttons, or
        // the browser sees a literal &amp; and pID never arrives.
        $extraActionButtons .= '<a href="'
            . zen_href_link($filename, 'pID=' . $productsId)
            . '" class="btn btn-sm btn-default btn-imagehandler" role="button"'
            . ' title="Additional Images" aria-label="Additional Images">'
            . $icon . '</a>';
    }
}

// Legacy class-name alias so companion plugins/templates that
// still reference the pre-rename name keep working.
if (!class_exists('zcObserverJnsAdditionalImages', false)) {
    class_alias('zcObserverZenxAdditionalImages', 'zcObserverJnsAdditionalImages');
}
