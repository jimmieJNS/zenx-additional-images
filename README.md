# zenX Additional Images

Catalog > zenX Additional Images admin gallery manager for Zen Cart 2.0.0–2.2.3.
No Image Handler required.

- Search a product by name, model, or ID — or click the image-icon
  button on a product row in Catalog > Categories/Products to open
  that product here directly. "Back to product" returns to the
  product edit page; "Back to category listing" returns to its category.
- Drag-and-drop (or browse) to upload JPG/PNG/GIF/WebP gallery images.
  Files land beside the product's main image (or in `images/Product_Pictures/`
  when there is no main image) with a unique `_addl_` name, mode 644.
- Rows are stored in the core `products_additional_images` table with
  `sort_order`, so a later switch to Database additional-image handling
  keeps working.
- Drag gallery cards to reorder; order saves on drop.
- Delete removes the gallery row and, when checked and the file is not
  used by any other product (main, additional, or legacy filename image),
  deletes the file too.
- "Make main" promotes a gallery image to `products_image` and moves the
  previous main into the gallery. Products with no main image can use the
  first upload as main.
- Legacy filename-matched images (`main_01.jpg`, `main_02.jpg`, ...) are
  shown in the gallery; "Import" registers them in the database (files are
  not moved) so they can be reordered/deleted here.

Storefront note: gallery rows use the core database additional-images
table. On a stock store, make sure your template/core additional-image
settings display database additional images; filename-matched images
that have not been imported may not show in the gallery until imported.

Uninstall removes only the admin menu entry; image files and database
rows are kept.

## Upgrading from v1.0.0 or earlier (plugin renamed in v1.0.2)

Copy the `ZenxAdditionalImages` folder into `zc_plugins/`, then install **zenX Additional Images** v1.0.4 from Admin > Plugins > Plugin Manager. Do not uninstall the old plugin first. The installer migrates the old registration, admin page and profile grants; configuration keys, settings and data are unchanged. Once v1.0.4 shows installed and enabled, delete the old plugin folder from `zc_plugins/`.


## v1.0.7 (2026-12-30)

- Direct-access guards: opening a plugin PHP file by its web address now shows "Illegal Access" instead of a server error.
