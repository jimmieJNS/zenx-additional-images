# zenX Additional Images v1.0.4 - Instructions

**Compatibility:** Zen Cart 2.0.0–2.2.3 (v1.0.2, 2026-12-23). Zen Cart 2.0.0-2.2.3 compatibility: define TABLE_PRODUCTS_ADDITIONAL_IMAGES when core does not (pre-2.2) and create the table if missing; product-listing icon shortcut needs Zen Cart 2.1+ (menu page works on 2.0).

1. Copy `ZenxAdditionalImages` into `zc_plugins/` so the plugin lives at `zc_plugins/ZenxAdditionalImages/v1.0.4/`.
2. Install **zenX Additional Images** from Admin > Plugins > Plugin Manager.
3. Configure it under Catalog > zenX Additional Images.

## Upgrading from v1.0.0 or earlier (plugin renamed in v1.0.2)

Copy the `ZenxAdditionalImages` folder into `zc_plugins/`, then install **zenX Additional Images** v1.0.4 from Admin > Plugins > Plugin Manager. Do not uninstall the old plugin first. The installer migrates the old registration, admin page and profile grants; configuration keys, settings and data are unchanged. Once v1.0.4 shows installed and enabled, delete the old plugin folder from `zc_plugins/`.

## Disable / uninstall

Disable or uninstall from Admin > Plugins > Plugin Manager. Uninstall removes the admin menu entry; customer/product data and image files are kept. Delete the plugin folder from `zc_plugins/` afterwards if you want it gone completely.


## v1.0.7 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
