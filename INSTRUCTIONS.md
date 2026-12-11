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
