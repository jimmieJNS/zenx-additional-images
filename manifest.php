<?php
return [
    'pluginVersion' => 'v1.0.1',
    'pluginName' => 'zenX Additional Images',
    'pluginDescription' => 'Admin additional product image manager under Catalog > Additional Images: search a product, drag-and-drop upload gallery images, drag to reorder, delete, make an image the main image, and import legacy filename-matched (_01, _02) images into the database gallery. No Image Handler required. Images are stored in the core products_additional_images table.',
    'pluginAuthor' => 'zenX',
    'pluginId' => 0,
    'zcVersions' => ['v2.2.0', 'v2.2.1', 'v2.2.2'],
    'changelog' => 'v1.0.1 2026-12-17: plugin folder and all internal names renamed to zenX (ZenxAdditionalImages folder, zenx_* admin page/files/classes/functions, zenx-* CSS/JS ids), with installer migration from the pre-rename registration, admin page, profile grants and stored setting helpers - configuration keys and zenx_ tables unchanged, delete the old plugin folder after installing; v1.0.0 initial release 2026-12-10',
    'github_repo' => '',
    'pluginGroups' => [],
];
