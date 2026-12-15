# zenX Additional Images — Instructions

Version v1.0.0 · Requires Zen Cart 2.2.0, 2.2.1 or 2.2.2 · Author: zenX

## What it does

Admin additional product image manager under **Catalog > Additional Images**. Search for a product, drag-and-drop upload gallery images, drag to reorder them, delete images, and make any gallery image the product's main image. It can also import legacy filename-matched images (`_01`, `_02`, …) into the database gallery. Images are stored in Zen Cart's core `products_additional_images` table. No Image Handler plugin is required.

## Requirements

Zen Cart 2.2.x only. Works with the core additional-images table; your template must already display additional images for shoppers to see them.

## Install

1. In your Zen Cart admin, go to **Modules > Plugin Manager**.
2. If the plugin is already listed, skip to step 4. Otherwise, upload the
   plugin folder (`JnsAdditionalImages`) into your store's
   `zc_plugins/` directory, keeping the version folder inside it
   (`zc_plugins/JnsAdditionalImages/v1.0.0/`).
3. In **Modules > Plugin Manager**, find the plugin in the list and click
   **Install**. The installer creates the tables and settings it needs.
4. If your admin profile does not see the new menu item, go to
   **Admin > Admins > Admin Profiles**, edit your profile, and tick the
   new page.
5. Test on a copy of your store first if you can, and take a backup
   (files + database) before installing any plugin.

## Uninstall

Go to **Modules > Plugin Manager**, select the plugin and click
**Uninstall**. Uninstalling removes the plugin's files from the store
and its admin pages. Check the plugin's own notes below for anything
it stores in the database that uninstalling does or does not remove.

## Configure

There are no settings to configure. Uploads go through the manager page itself.

## How to use it

1. Go to **Catalog > Additional Images** and search for the product by name or model.
2. Drag images onto the upload area, or use the import option for existing `_01` / `_02` files already on the server.
3. Drag images into the order you want them shown.
4. To make a gallery image the main product image, use the make-main action on that image.
5. Delete any image you no longer want.

Day to day: use it when a product needs more than one photo, or when you want to change the order the photos appear in.

## Notes and conflicts

Deleting an image in the manager removes it from the gallery. Keep your original image files backed up elsewhere.

---
*zenX plugin for Zen Cart. Install on a test copy of your store first, and keep a backup.*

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
