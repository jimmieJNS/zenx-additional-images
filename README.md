# zenX Additional Images

Catalog > Additional Images admin gallery manager for Zen Cart 2.2.x.
No Image Handler required.

- Search a product by name, model, or ID.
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

Storefront note: this plugin is the admin manager. Whether database
additional images show on product pages depends on your template/core
additional-image handling.

Uninstall removes only the admin menu entry; image files and database
rows are kept.

---

## Install

1. Back up your store files and database, and test on a copy of your store
   first if you can.
2. Unzip the download and copy the plugin folder so the store contains
   `zc_plugins/JnsAdditionalImages/v1.0.0/manifest.php` (that is, upload the `JnsAdditionalImages`
   folder into `zc_plugins/`, keeping the `v1.0.0` version folder inside it).
   Do not rename the `JnsAdditionalImages` folder and do not copy the files loose into
   the store root. No core files are edited.
3. In Zen Cart admin go to **Modules > Plugin Manager**, find the plugin,
   and click **Install**.
4. If your admin profile does not see **Catalog > Additional Images**,
   grant it under **Admin > Admins > Admin Profiles**.

## Upgrade

Back up first. Replace `zc_plugins/JnsAdditionalImages/v1.0.0/` with the
new package contents (or add the newer version folder) and run the Plugin
Manager upgrade/install as prompted. The installer creates the
`products_additional_images` table only if it is missing and never drops
it; existing gallery rows and image files are kept.

## Uninstall

In **Modules > Plugin Manager**, uninstall **zenX Additional Images**.
That removes only the **Catalog > Additional Images** admin page
registration.

## Data retained / purge (complete removal)

Retained on uninstall, on purpose: the `products_additional_images`
table (with your `DB_PREFIX`, if any) and all its gallery rows, every
uploaded image file under your store's `images/` directory, and each
product's main image (`products.products_image`) exactly as last set.
Reinstalling reconnects to the same gallery. Note: this plugin is the
admin manager; whether gallery images show on the storefront depends on
your template/core additional-image handling.

To purge completely after uninstalling: delete the
`zc_plugins/JnsAdditionalImages/` folder and the gallery image files you
uploaded (under `images/`), and — **only if nothing else on your store
uses database additional images** — run the SQL below, replacing
`PREFIX_` with your Zen Cart `DB_PREFIX` (often blank). This permanently
deletes the gallery rows (not the products or their main images).

```sql
DROP TABLE IF EXISTS PREFIX_products_additional_images;
```

## External services

**None.** The plugin makes no external service calls; uploads, reordering
and deletion all happen on your own server.
