<?php
return [
    'pluginVersion' => 'v1.0.6',
    'pluginName' => 'zenX Additional Images',
    'pluginDescription' => 'Admin additional product image manager under Catalog > Additional Images: search a product, drag-and-drop upload gallery images, drag to reorder, delete, make an image the main image, and import legacy filename-matched (_01, _02) images into the database gallery. No Image Handler required. Images are stored in the core products_additional_images table.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v200', 'v201', 'v210', 'v221', 'v222', 'v223'],
    'changelog' => 'v1.0.6 2026-12-27: Product-listing Additional Images button counts legacy filename images (main_01.jpg) plus DB gallery rows and highlights/tooltips accordingly (LX105 etc. stayed dashed while manager showed 1 importable filename image); companion zenX Admin listing state counts the same set; v1.0.5 2026-12-26: Product edit Images tab now lists database gallery images (shared room scenes) plus filename-matched images in Filename-Matching mode, matching manager/storefront; v1.0.4 2026-12-26: Product-listing action button now uses stacked-images glyph and its own btn-additional-images class, distinct from Image Handler single-image/btn-imagehandler, so it cannot be mistaken for or merged with that button; v1.0.3 2026-12-26: Upload button fix - with no files chosen the button now reads Choose pictures and opens the file picker instead of silently submitting an empty form; with files chosen it reads Upload pictures (n) and uploads; clear ready/none-chosen feedback under the button; AVIF accepted alongside JPG/PNG/GIF/WebP; v1.0.2 2026-12-23: Zen Cart 2.0.0-2.2.3 compatibility: define TABLE_PRODUCTS_ADDITIONAL_IMAGES when core does not (pre-2.2) and create the table if missing; product-listing icon shortcut needs Zen Cart 2.1+ (menu page works on 2.0); v1.0.1 2026-12-17: plugin folder and all internal names renamed to zenX (ZenxAdditionalImages folder, zenx_* admin page/files/classes/functions, zenx-* CSS/JS ids), with installer migration from the pre-rename registration, admin page, profile grants and stored setting helpers - configuration keys and zenx_ tables unchanged, delete the old plugin folder after installing; v1.0.0 initial release 2026-12-10',
    'github_repo' => '',
    'pluginGroups' => [],
];
