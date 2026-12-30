<?php
if (!defined('IS_ADMIN_FLAG') && !is_file('includes/application_top.php')) { die('Illegal Access'); }

// Legacy function-name aliases (pre-rename) for companion code.
if (!function_exists('jns_ai_e')) { function jns_ai_e($v) { return zenx_ai_e($v); } }
if (!function_exists('jns_ai_product')) { function jns_ai_product(int $pid) { return zenx_ai_product($pid); } }
if (!function_exists('jns_ai_category_path')) { function jns_ai_category_path(int $catId) { return zenx_ai_category_path($catId); } }
if (!function_exists('jns_ai_db_images')) { function jns_ai_db_images(int $pid) { return zenx_ai_db_images($pid); } }
if (!function_exists('jns_ai_filename_images')) { function jns_ai_filename_images(string $main) { return zenx_ai_filename_images($main); } }
if (!function_exists('jns_ai_next_sort')) { function jns_ai_next_sort(int $pid) { return zenx_ai_next_sort($pid); } }
if (!function_exists('jns_ai_redirect')) { function jns_ai_redirect(int $pid) { return zenx_ai_redirect($pid); } }
if (!function_exists('jns_ai_file_unshared')) { function jns_ai_file_unshared(string $file, int $pid) { return zenx_ai_file_unshared($file, $pid); } }
/** Catalog > Additional Images (zenX): drag-and-drop gallery manager.
 *  Stores rows in core products_additional_images; no Image Handler needed.
 *  Legacy filename-matched images (main_01.jpg ...) are shown read-only
 *  until imported into the manager, after which they can be reordered/deleted.
 */
require 'includes/application_top.php';
global $db, $messageStack;
if (!defined('TABLE_PRODUCTS_ADDITIONAL_IMAGES')) {
    define('TABLE_PRODUCTS_ADDITIONAL_IMAGES', DB_PREFIX . 'products_additional_images');
}

function zenx_ai_e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function zenx_ai_product(int $pid): ?array
{
    global $db;
    if ($pid <= 0) return null;
    $r = $db->Execute("SELECT p.products_id, p.products_model, p.products_image, p.products_status,
                              p.master_categories_id, p.products_type,
                              pd.products_name
                       FROM " . TABLE_PRODUCTS . " p
                       JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd
                         ON pd.products_id = p.products_id
                        AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
                       WHERE p.products_id = " . $pid . " LIMIT 1");
    return $r->EOF ? null : $r->fields;
}

/** Full cPath (ancestry) for a category, e.g. "9_2489". */
function zenx_ai_category_path(int $catId): string
{
    global $db;
    $ids = [];
    $seen = [];
    while ($catId > 0 && !isset($seen[$catId]) && count($ids) < 20) {
        $seen[$catId] = true;
        array_unshift($ids, $catId);
        $r = $db->Execute("SELECT parent_id FROM " . TABLE_CATEGORIES
            . " WHERE categories_id = " . $catId . " LIMIT 1");
        if ($r->EOF) break;
        $catId = (int)$r->fields['parent_id'];
    }
    return implode('_', $ids);
}

function zenx_ai_db_images(int $pid): array
{
    global $db;
    $out = [];
    $r = $db->Execute("SELECT id, additional_image, sort_order FROM " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                       WHERE products_id = " . $pid . " ORDER BY sort_order, id");
    while (!$r->EOF) { $out[] = $r->fields; $r->MoveNext(); }
    return $out;
}

/** Legacy _01, _02 ... files matching the main image name. */
function zenx_ai_filename_images(string $main): array
{
    if ($main === '') return [];
    $base = preg_replace('/\.[^.]+$/', '', $main);
    $ext = pathinfo($main, PATHINFO_EXTENSION);
    if ($ext === '') return [];
    $out = [];
    for ($i = 1; $i <= 30; $i++) {
        $candidate = $base . '_' . sprintf('%02d', $i) . '.' . $ext;
        if (file_exists(DIR_FS_CATALOG . DIR_WS_IMAGES . $candidate)) $out[] = $candidate;
    }
    return $out;
}

function zenx_ai_next_sort(int $pid): int
{
    global $db;
    $r = $db->Execute("SELECT MAX(sort_order) AS m FROM " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                       WHERE products_id = " . $pid);
    return ($r->EOF || $r->fields['m'] === null) ? 10 : (int)$r->fields['m'] + 10;
}

function zenx_ai_redirect(int $pid): void
{
    zen_redirect(zen_href_link(FILENAME_ZENX_ADDITIONAL_IMAGES, 'pID=' . $pid));
}

/** True when no other product uses this file as main/additional/legacy image. */
function zenx_ai_file_unshared(string $file, int $pid): bool
{
    global $db;
    $esc = zen_db_input($file);
    $r = $db->Execute("SELECT COUNT(*) AS c FROM " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                       WHERE additional_image = '" . $esc . "' AND products_id <> " . $pid);
    if ((int)$r->fields['c'] > 0) return false;
    $r = $db->Execute("SELECT COUNT(*) AS c FROM " . TABLE_PRODUCTS . "
                       WHERE products_image = '" . $esc . "'");
    if ((int)$r->fields['c'] > 0) return false;
    // Legacy pattern: file is base_NN.ext for some product whose main is base.*
    if (preg_match('/^(.*)_\d{2}\.[^.]+$/', $file, $m)) {
        $r = $db->Execute("SELECT COUNT(*) AS c FROM " . TABLE_PRODUCTS . "
                           WHERE products_image LIKE '" . zen_db_input($m[1]) . ".%'");
        if ((int)$r->fields['c'] > 0) return false;
    }
    return true;
}

$pid = (int)($_GET['pID'] ?? $_POST['pID'] ?? 0);
$product = zenx_ai_product($pid);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['securityToken'])
        || !hash_equals((string)($_SESSION['securityToken'] ?? ''), (string)$_POST['securityToken'])) {
        $messageStack->add_session('Security token mismatch. Please try again.', 'error');
        zenx_ai_redirect($pid);
    }
    if (!$product) {
        $messageStack->add_session('Pick a product first.', 'error');
        zen_redirect(zen_href_link(FILENAME_ZENX_ADDITIONAL_IMAGES));
    }
    $action = (string)($_POST['zenx_ai_action'] ?? '');

    if ($action === 'upload') {
        $files = $_FILES['images'] ?? null;
        if (!$files || !is_array($files['name'] ?? null)) {
            $messageStack->add_session('No files were received. Each file must be under '
                . ini_get('upload_max_filesize') . ' and the whole batch under '
                . ini_get('post_max_size') . '.', 'error');
            zenx_ai_redirect($pid);
        }
        $mimeExt = ['image/jpeg' => 'jpg', 'image/png' => 'png',
                    'image/gif' => 'gif', 'image/webp' => 'webp', 'image/avif' => 'avif'];
        $main = (string)$product['products_image'];
        $dir = $main !== '' ? trim(str_replace('\\', '/', dirname($main)), '.') : 'Product_Pictures';
        if ($dir === '' || $dir === '.') $dir = '';
        $absDir = DIR_FS_CATALOG . DIR_WS_IMAGES . ($dir !== '' ? $dir . '/' : '');
        if (!is_dir($absDir)) @mkdir($absDir, 0755, true);
        $base = $main !== '' ? pathinfo($main, PATHINFO_FILENAME)
                             : preg_replace('/[^A-Za-z0-9_-]+/', '-', (string)($product['products_model'] ?: $pid));
        $base = trim(preg_replace('/[^A-Za-z0-9_-]+/', '-', $base), '-') ?: ('product-' . $pid);
        $sort = zenx_ai_next_sort($pid);
        $added = 0; $errors = [];
        $makeMain = $main === '' && !empty($_POST['first_as_main']);
        foreach ($files['name'] as $i => $origName) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
            if (($files['error'][$i] ?? 1) !== UPLOAD_ERR_OK) {
                $errors[] = $origName . ': upload error (file too large? limit '
                    . ini_get('upload_max_filesize') . ')';
                continue;
            }
            $info = @getimagesize($files['tmp_name'][$i]);
            $mime = $info['mime'] ?? '';
            if (!isset($mimeExt[$mime])) {
                $errors[] = $origName . ': not a JPG, PNG, GIF, WebP or AVIF image.';
                continue;
            }
            $name = $base . '_addl_' . date('YmdHis') . '_' . bin2hex(random_bytes(3))
                  . '.' . $mimeExt[$mime];
            $rel = ($dir !== '' ? $dir . '/' : '') . $name;
            if (!move_uploaded_file($files['tmp_name'][$i], $absDir . $name)) {
                $errors[] = $origName . ': could not save into images/' . $dir;
                continue;
            }
            @chmod($absDir . $name, 0644);
            if ($makeMain) {
                $db->Execute("UPDATE " . TABLE_PRODUCTS . " SET products_image = '"
                    . zen_db_input($rel) . "', products_last_modified = NOW()
                    WHERE products_id = " . $pid);
                $makeMain = false;
                $messageStack->add_session('Main image set to ' . $rel, 'success');
            } else {
                $db->Execute("INSERT IGNORE INTO " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                    (products_id, additional_image, sort_order) VALUES (" . $pid . ", '"
                    . zen_db_input($rel) . "', " . $sort . ")");
                $sort += 10;
            }
            $added++;
        }
        if ($added) $messageStack->add_session($added . ' image(s) uploaded.', 'success');
        foreach ($errors as $e) $messageStack->add_session($e, 'error');
        if (!$added && !$errors) $messageStack->add_session('No files selected.', 'warning');
        zenx_ai_redirect($pid);
    }

    if ($action === 'reorder') {
        $ids = array_values(array_filter(array_map('intval',
            explode(',', (string)($_POST['image_order'] ?? '')))));
        $owned = array_map(static fn($r) => (int)$r['id'], zenx_ai_db_images($pid));
        $sort = 10;
        foreach ($ids as $id) {
            if (!in_array($id, $owned, true)) continue;
            $db->Execute("UPDATE " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                          SET sort_order = " . $sort . "
                          WHERE id = " . $id . " AND products_id = " . $pid);
            $sort += 10;
        }
        $messageStack->add_session('Gallery order saved.', 'success');
        zenx_ai_redirect($pid);
    }

    if ($action === 'import_filename') {
        $known = array_column(zenx_ai_db_images($pid), 'additional_image');
        $sort = zenx_ai_next_sort($pid);
        $added = 0;
        foreach (zenx_ai_filename_images((string)$product['products_image']) as $file) {
            if (in_array($file, $known, true)) continue;
            $db->Execute("INSERT IGNORE INTO " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                (products_id, additional_image, sort_order) VALUES (" . $pid . ", '"
                . zen_db_input($file) . "', " . $sort . ")");
            $sort += 10; $added++;
        }
        $messageStack->add_session($added
            ? $added . ' filename image(s) imported — now draggable/deletable here.'
            : 'Nothing new to import.', $added ? 'success' : 'warning');
        zenx_ai_redirect($pid);
    }

    if ($action === 'delete') {
        $id = (int)($_POST['image_id'] ?? 0);
        $r = $db->Execute("SELECT additional_image FROM " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                           WHERE id = " . $id . " AND products_id = " . $pid . " LIMIT 1");
        if ($r->EOF) {
            $messageStack->add_session('Image not found for this product.', 'error');
            zenx_ai_redirect($pid);
        }
        $file = (string)$r->fields['additional_image'];
        $db->Execute("DELETE FROM " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                      WHERE id = " . $id . " AND products_id = " . $pid);
        $note = 'Removed from gallery: ' . $file;
        if (!empty($_POST['delete_file'])) {
            $abs = DIR_FS_CATALOG . DIR_WS_IMAGES . $file;
            $root = realpath(DIR_FS_CATALOG . DIR_WS_IMAGES);
            $real = realpath($abs);
            if ($real && $root && strpos($real, $root) === 0 && zenx_ai_file_unshared($file, $pid)) {
                $note .= @unlink($real) ? ' (file deleted)' : ' (file could not be deleted)';
            } else {
                $note .= ' (file kept — used elsewhere or not found)';
            }
        }
        $messageStack->add_session($note, 'success');
        zenx_ai_redirect($pid);
    }

    if ($action === 'make_main') {
        $id = (int)($_POST['image_id'] ?? 0);
        $r = $db->Execute("SELECT additional_image FROM " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                           WHERE id = " . $id . " AND products_id = " . $pid . " LIMIT 1");
        if ($r->EOF) {
            $messageStack->add_session('Image not found for this product.', 'error');
            zenx_ai_redirect($pid);
        }
        $newMain = (string)$r->fields['additional_image'];
        $oldMain = (string)$product['products_image'];
        $db->Execute("DELETE FROM " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                      WHERE id = " . $id . " AND products_id = " . $pid);
        if ($oldMain !== '' && $oldMain !== $newMain) {
            $min = $db->Execute("SELECT MIN(sort_order) AS m FROM " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                                 WHERE products_id = " . $pid);
            $sort = ($min->EOF || $min->fields['m'] === null) ? 10 : (int)$min->fields['m'] - 10;
            $db->Execute("INSERT IGNORE INTO " . TABLE_PRODUCTS_ADDITIONAL_IMAGES . "
                (products_id, additional_image, sort_order) VALUES (" . $pid . ", '"
                . zen_db_input($oldMain) . "', " . $sort . ")");
        }
        $db->Execute("UPDATE " . TABLE_PRODUCTS . " SET products_image = '"
            . zen_db_input($newMain) . "', products_last_modified = NOW()
            WHERE products_id = " . $pid);
        $messageStack->add_session('Main image is now ' . $newMain
            . ($oldMain !== '' ? '; previous main moved into the gallery.' : '.'), 'success');
        zenx_ai_redirect($pid);
    }
}

$token = (string)($_SESSION['securityToken'] ?? '');
$q = trim((string)($_GET['q'] ?? ''));
$results = [];
if ($q !== '' && !$product) {
    $like = '%' . zen_db_input($q) . '%';
    $r = $db->Execute("SELECT p.products_id, p.products_model, p.products_image, p.products_status,
                              pd.products_name
                       FROM " . TABLE_PRODUCTS . " p
                       JOIN " . TABLE_PRODUCTS_DESCRIPTION . " pd
                         ON pd.products_id = p.products_id
                        AND pd.language_id = " . (int)$_SESSION['languages_id'] . "
                       WHERE pd.products_name LIKE '" . $like . "'
                          OR p.products_model LIKE '" . $like . "'
                          OR p.products_id = " . (int)$q . "
                       ORDER BY pd.products_name LIMIT 50");
    while (!$r->EOF) { $results[] = $r->fields; $r->MoveNext(); }
}
$dbImages = $product ? zenx_ai_db_images($pid) : [];
$knownFiles = array_column($dbImages, 'additional_image');
$legacyImages = $product
    ? array_values(array_diff(zenx_ai_filename_images((string)$product['products_image']), $knownFiles))
    : [];

?>
<!doctype html>
<html <?php echo HTML_PARAMS; ?>>
<head>
<meta charset="<?php echo CHARSET; ?>">
<title>Additional Images</title>
<?php require DIR_WS_INCLUDES . 'admin_html_head.php'; ?>
</head>
<body>
<?php require DIR_WS_INCLUDES . 'header.php'; ?>
<style>
.zenx-ai{padding:10px 18px 18px}.zenx-ai h1{font-size:24px;margin:2px 0;color:var(--zenx-primary,#1b3a5c);font-weight:700}
body.zenx-admin-skin.zenx-dark .zenx-ai h1{color:#fff}
.zenx-ai .ai-top{display:flex;align-items:center;gap:18px;flex-wrap:wrap;position:sticky;top:0;z-index:20;padding:8px 0;background:inherit}
.zenx-ai .ai-sub{margin:0;opacity:.8}.zenx-ai .ai-search{display:flex;gap:8px;align-items:center;margin-left:auto}
.zenx-ai .ai-search input{width:min(420px,60vw);height:38px}.zenx-ai .ai-search .btn{height:38px;padding:7px 18px}
.zenx-ai .ai-panel{background:#fff;border:1px solid #dbe4ef;border-radius:10px;padding:12px 14px;box-shadow:0 1px 4px rgba(0,0,0,.06)}
body.zenx-admin-skin.zenx-dark .zenx-ai .ai-panel{background:#1e242e;border-color:#333c48;color:#dde3ea}
body.zenx-admin-skin.zenx-dark .zenx-ai .form-control{background:#232b36;color:#dde3ea;border-color:#3a4452}
.zenx-ai h2{font-size:19px;margin:4px 0 8px}.zenx-ai h3{font-size:16px;margin:2px 0 8px}
.zenx-ai .ai-results{display:grid;grid-template-columns:repeat(auto-fill,minmax(330px,1fr));gap:8px;max-height:calc(100vh - 235px);overflow:auto;padding-right:4px}
.zenx-ai .ai-result{display:flex;gap:10px;align-items:center;border:1px solid #dbe4ef;border-radius:8px;padding:6px 8px;background:#fff}
body.zenx-admin-skin.zenx-dark .zenx-ai .ai-result{background:#232b36;border-color:#333c48}
.zenx-ai .ai-result img{width:62px;height:54px;object-fit:contain;flex:0 0 62px}
.zenx-ai .ai-result .noimg{width:62px;height:54px;flex:0 0 62px;display:flex;align-items:center;text-align:center;font-size:10px;opacity:.65}
.zenx-ai .ai-result .grow{flex:1;min-width:0}.zenx-ai .ai-result strong{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.zenx-ai .fn{font-size:11px;opacity:.72;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.zenx-ai .ai-empty{margin-top:10px;text-align:center;padding:26px 14px;opacity:.85}
.zenx-ai .ai-head{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.zenx-ai .ai-head .sp{flex:1}
.zenx-ai .ai-work{display:grid;grid-template-columns:330px minmax(0,1fr);gap:12px;align-items:start;margin-top:10px}
.zenx-ai .ai-upload{position:sticky;top:58px}
.zenx-ai-drop{border:3px dashed #8aa4bd;border-radius:10px;padding:18px 12px;text-align:center;background:#f4f8fc;cursor:pointer}
body.zenx-admin-skin.zenx-dark .zenx-ai-drop{background:#232b36;border-color:#4a5a6d}
.zenx-ai-drop.dragover{border-color:#337ab7;background:#e3f0fb}
.zenx-ai .ai-upload .btn-primary{width:100%;height:40px;margin-top:10px;font-weight:700}
.zenx-ai-note{font-weight:600}
.zenx-ai-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(148px,1fr));gap:10px;max-height:calc(100vh - 245px);overflow:auto;padding-right:4px}
.zenx-ai-card{border:1px solid #dbe4ef;border-radius:8px;padding:7px;background:#fff;min-width:0}
body.zenx-admin-skin.zenx-dark .zenx-ai-card{background:#232b36;border-color:#333c48}
.zenx-ai-card img{max-width:100%;height:96px;object-fit:contain;display:block;margin:0 auto}
.zenx-ai-card .noimg{height:96px;display:flex;align-items:center;justify-content:center;opacity:.65;text-align:center}
.zenx-ai-card.dragging{opacity:.4}.zenx-ai-card.dragover{outline:3px solid #337ab7}
.zenx-ai-handle{cursor:move;font-weight:bold;color:#337ab7;font-size:12px}
.zenx-ai-preview img{width:54px;height:54px;object-fit:contain;margin:3px;border:1px solid #ccd6e2;border-radius:4px}
.zenx-ai .ai-actions{display:flex;gap:5px;flex-wrap:wrap;align-items:center;margin-top:5px}
.zenx-ai .ai-actions form{display:contents}.zenx-ai .ai-actions label{font-size:10px;font-weight:400;margin:0}
@media(max-width:900px){.zenx-ai .ai-work{grid-template-columns:1fr}.zenx-ai .ai-upload{position:static}.zenx-ai-grid{max-height:none}.zenx-ai .ai-search{margin-left:0}}
</style>
<div class="container-fluid zenx-ai">
  <div class="ai-top">
    <div><h1>zenX Additional Images</h1>
    <p class="ai-sub">Search a product, drop pictures in, drag gallery cards to reorder.</p></div>
    <form method="get" action="<?php echo zen_href_link(FILENAME_ZENX_ADDITIONAL_IMAGES); ?>" class="ai-search">
      <input type="hidden" name="cmd" value="<?php echo zenx_ai_e(FILENAME_ZENX_ADDITIONAL_IMAGES); ?>">
      <input type="text" name="q" class="form-control" autofocus
             value="<?php echo zenx_ai_e($q); ?>" placeholder="Find product — name, model, or ID">
      <button type="submit" class="btn btn-primary">Search</button>
    </form>
  </div>
  <?php if ($q === '' && !$product) : ?>
    <div class="ai-panel ai-empty"><strong>Start with a product search above.</strong><br>
    Results stay in a compact list here — pick one and upload + gallery open side by side, no long scroll.</div>
  <?php endif; ?>

  <?php if ($q !== '' && !$product) : ?>
    <h2><?php echo count($results); ?> match(es)</h2>
    <?php if (!$results) : ?><p>No products match “<?php echo zenx_ai_e($q); ?>”.</p><?php endif; ?>
    <div class="ai-results">
    <?php foreach ($results as $row) : ?>
      <div class="ai-result">
        <?php echo $row['products_image'] !== ''
            ? zen_info_image($row['products_image'], $row['products_name'], 62, 54)
            : '<div class="noimg">Picture Coming Soon</div>'; ?>
        <div class="grow"><strong title="<?php echo zenx_ai_e($row['products_name']); ?>"><?php echo zenx_ai_e($row['products_name']); ?></strong>
        <span class="fn"><?php echo zenx_ai_e($row['products_model']); ?> · #<?php echo (int)$row['products_id']; ?>
          <?php echo (int)$row['products_status'] === 1 ? '' : ' · disabled'; ?></span></div>
        <a class="btn btn-sm btn-primary"
           href="<?php echo zen_href_link(FILENAME_ZENX_ADDITIONAL_IMAGES, 'pID=' . (int)$row['products_id']); ?>">
           Manage</a>
      </div>
    <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($product) : ?>
    <div class="ai-head"><h2><?php echo zenx_ai_e($product['products_name']); ?>
      <small><?php echo zenx_ai_e($product['products_model']); ?> · #<?php echo $pid; ?></small></h2><span class="sp"></span>
    <?php
      $zenxAiCpath = zenx_ai_category_path((int)($product['master_categories_id'] ?? 0));
      $zenxAiEditParams = ($zenxAiCpath !== '' ? 'cPath=' . $zenxAiCpath . '&' : '')
          . 'product_type=' . (int)($product['products_type'] ?? 1)
          . '&pID=' . $pid . '&action=new_product';
      $zenxAiListParams = ($zenxAiCpath !== '' ? 'cPath=' . $zenxAiCpath . '&' : '') . 'pID=' . $pid;
    ?>
    <span>
      <a class="btn btn-sm btn-primary"
         href="<?php echo zen_href_link(FILENAME_PRODUCT, $zenxAiEditParams); ?>">← Back to product</a>
      <a class="btn btn-sm btn-default"
         href="<?php echo zen_href_link(FILENAME_CATEGORY_PRODUCT_LISTING, $zenxAiListParams); ?>">Back to category listing</a>
      <a class="btn btn-sm btn-default"
         href="<?php echo zen_href_link(FILENAME_ZENX_ADDITIONAL_IMAGES); ?>">Search another product</a>
      <a class="btn btn-sm btn-default" target="_blank" rel="noopener"
         href="<?php echo zenx_ai_e(HTTP_CATALOG_SERVER . DIR_WS_CATALOG
             . 'index.php?main_page=product_info&products_id=' . $pid); ?>">View product page</a>
    </span></div>
    <div class="ai-work"><div class="ai-panel ai-upload">
    <h3>Upload pictures</h3>
    <form method="post" enctype="multipart/form-data" id="zenxAiUploadForm"
          action="<?php echo zen_href_link(FILENAME_ZENX_ADDITIONAL_IMAGES, 'pID=' . $pid); ?>">
      <input type="hidden" name="securityToken" value="<?php echo zenx_ai_e($token); ?>">
      <input type="hidden" name="zenx_ai_action" value="upload">
      <input type="hidden" name="pID" value="<?php echo $pid; ?>">
      <div class="zenx-ai-drop" id="zenxAiDrop">
        <strong>Drag &amp; drop pictures here</strong><br>
        or click to browse — JPG, PNG, GIF, WebP or AVIF, up to
        <?php echo zenx_ai_e(ini_get('upload_max_filesize')); ?> each,
        <?php echo zenx_ai_e(ini_get('post_max_size')); ?> per batch.
        <input type="file" name="images[]" id="zenxAiFiles" multiple
               accept="image/jpeg,image/png,image/gif,image/webp,image/avif" style="display:none">
        <div class="zenx-ai-preview" id="zenxAiPreview"></div>
      </div>
      <?php if ((string)$product['products_image'] === '') : ?>
        <label style="display:block;margin-top:8px">
          <input type="checkbox" name="first_as_main" value="1" checked>
          This product has no main picture — use the first uploaded picture as the main image
        </label>
      <?php endif; ?>
      <button type="submit" class="btn btn-primary" id="zenxAiUploadBtn">Choose pictures</button>
      <div class="zenx-ai-note" id="zenxAiNote" aria-live="polite" style="margin-top:6px"></div>
    </form></div>
    <div class="ai-panel">
    <h3>Gallery (<?php echo 1 + count($dbImages) + count($legacyImages); ?>)</h3>
    <p class="help-block" style="margin:0 0 8px">Main first. Drag managed cards to reorder — saves on drop.</p>
    <div class="zenx-ai-grid" id="zenxAiGrid">
      <div class="zenx-ai-card">
        <?php echo (string)$product['products_image'] !== ''
            ? zen_info_image($product['products_image'], $product['products_name'], 140, 96)
            : '<div class="noimg">Picture Coming Soon</div>'; ?>
        <span class="label label-primary">MAIN</span>
        <div class="fn" title="<?php echo zenx_ai_e($product['products_image'] ?: '(none)'); ?>"><?php echo zenx_ai_e($product['products_image'] ?: '(none)'); ?></div>
      </div>

      <?php foreach ($dbImages as $img) : ?>
      <div class="zenx-ai-card" draggable="true" data-image-id="<?php echo (int)$img['id']; ?>">
        <div class="zenx-ai-handle" title="Drag to reorder">⠿ drag</div>
        <?php echo zen_info_image($img['additional_image'], $product['products_name'], 140, 96); ?>
        <div class="fn" title="<?php echo zenx_ai_e($img['additional_image']); ?>"><?php echo zenx_ai_e($img['additional_image']); ?></div>
        <div class="ai-actions">
        <form method="post" style="display:inline"
              action="<?php echo zen_href_link(FILENAME_ZENX_ADDITIONAL_IMAGES, 'pID=' . $pid); ?>">
          <input type="hidden" name="securityToken" value="<?php echo zenx_ai_e($token); ?>">
          <input type="hidden" name="zenx_ai_action" value="make_main">
          <input type="hidden" name="pID" value="<?php echo $pid; ?>">
          <input type="hidden" name="image_id" value="<?php echo (int)$img['id']; ?>">
          <button type="submit" class="btn btn-xs btn-default">Make main</button>
        </form>
        <form method="post" style="display:inline"
              onsubmit="return confirm('Remove this image from the gallery?');"
              action="<?php echo zen_href_link(FILENAME_ZENX_ADDITIONAL_IMAGES, 'pID=' . $pid); ?>">
          <input type="hidden" name="securityToken" value="<?php echo zenx_ai_e($token); ?>">
          <input type="hidden" name="zenx_ai_action" value="delete">
          <input type="hidden" name="pID" value="<?php echo $pid; ?>">
          <input type="hidden" name="image_id" value="<?php echo (int)$img['id']; ?>">
          <label class="fn"><input type="checkbox" name="delete_file" value="1" checked>
            delete file if unused</label>
          <button type="submit" class="btn btn-xs btn-danger">Delete</button>
        </form></div>
      </div>
      <?php endforeach; ?>

      <?php foreach ($legacyImages as $file) : ?>
      <div class="zenx-ai-card">
        <?php echo zen_info_image($file, $product['products_name'], 140, 96); ?>
        <span class="label label-warning">FILENAME IMAGE</span>
        <div class="fn" title="<?php echo zenx_ai_e($file); ?>"><?php echo zenx_ai_e($file); ?></div>
        <p class="fn">Shows in the gallery by filename. Import below to reorder or delete it here.</p>
      </div>
      <?php endforeach; ?>
    </div>

    <?php if ($legacyImages) : ?>
    <form method="post" style="margin-top:10px" action="<?php echo zen_href_link(FILENAME_ZENX_ADDITIONAL_IMAGES, 'pID=' . $pid); ?>">
      <input type="hidden" name="securityToken" value="<?php echo zenx_ai_e($token); ?>">
      <input type="hidden" name="zenx_ai_action" value="import_filename">
      <input type="hidden" name="pID" value="<?php echo $pid; ?>">
      <button type="submit" class="btn btn-info">
        Import <?php echo count($legacyImages); ?> filename image(s) into the manager</button>
      <span class="help-block">Files are not moved or renamed — they are registered
        in the gallery database so they can be reordered and deleted here.</span>
    </form>
    <?php endif; ?>

    </div></div>
    <form method="post" id="zenxAiReorder"
          action="<?php echo zen_href_link(FILENAME_ZENX_ADDITIONAL_IMAGES, 'pID=' . $pid); ?>">
      <input type="hidden" name="securityToken" value="<?php echo zenx_ai_e($token); ?>">
      <input type="hidden" name="zenx_ai_action" value="reorder">
      <input type="hidden" name="pID" value="<?php echo $pid; ?>">
      <input type="hidden" name="image_order" id="zenxAiOrder" value="">
    </form>
  <?php endif; ?>
</div>
<script>
(function () {
  var drop = document.getElementById('zenxAiDrop');
  var input = document.getElementById('zenxAiFiles');
  var preview = document.getElementById('zenxAiPreview');
  var uploadBtn = document.getElementById('zenxAiUploadBtn');
  var uploadForm = document.getElementById('zenxAiUploadForm');
  var note = document.getElementById('zenxAiNote');
  function refreshUploadBtn() {
    if (!uploadBtn || !input) return;
    var n = input.files ? input.files.length : 0;
    uploadBtn.textContent = n
      ? 'Upload pictures (' + n + ')'
      : 'Choose pictures';
    if (note) note.textContent = n
      ? n + ' file(s) ready — click “Upload pictures” to save them.'
      : 'No pictures chosen yet — click “Choose pictures” or drop files in the box above.';
  }
  if (uploadBtn && input) {
    uploadBtn.addEventListener('click', function (e) {
      if (!input.files || !input.files.length) {
        e.preventDefault();
        input.click();
      }
    });
  }
  if (uploadForm && input) {
    uploadForm.addEventListener('submit', function (e) {
      if (!input.files || !input.files.length) {
        e.preventDefault();
        refreshUploadBtn();
        input.click();
      }
    });
  }
  if (drop && input) {
    drop.addEventListener('click', function (e) {
      if (e.target !== input) input.click();
    });
    ['dragenter', 'dragover'].forEach(function (ev) {
      drop.addEventListener(ev, function (e) {
        e.preventDefault(); drop.classList.add('dragover');
      });
    });
    ['dragleave', 'drop'].forEach(function (ev) {
      drop.addEventListener(ev, function (e) {
        e.preventDefault(); drop.classList.remove('dragover');
      });
    });
    drop.addEventListener('drop', function (e) {
      if (e.dataTransfer && e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        showPreview();
      }
    });
    input.addEventListener('change', showPreview);
    refreshUploadBtn();
    function showPreview() {
      preview.innerHTML = '';
      Array.prototype.forEach.call(input.files, function (f) {
        if (!/^image\//.test(f.type)) return;
        var img = document.createElement('img');
        img.src = URL.createObjectURL(f);
        img.title = f.name;
        preview.appendChild(img);
      });
      refreshUploadBtn();
    }
  }

  var grid = document.getElementById('zenxAiGrid');
  if (!grid) return;
  var dragged = null;
  grid.querySelectorAll('[data-image-id]').forEach(function (card) {
    card.addEventListener('dragstart', function () {
      dragged = card; card.classList.add('dragging');
    });
    card.addEventListener('dragend', function () {
      card.classList.remove('dragging');
      grid.querySelectorAll('.dragover').forEach(function (c) {
        c.classList.remove('dragover');
      });
    });
    card.addEventListener('dragover', function (e) {
      e.preventDefault();
      if (!dragged || dragged === card) return;
      card.classList.add('dragover');
      var rect = card.getBoundingClientRect();
      var after = (e.clientX - rect.left) > rect.width / 2;
      grid.insertBefore(dragged, after ? card.nextSibling : card);
    });
    card.addEventListener('dragleave', function () {
      card.classList.remove('dragover');
    });
    card.addEventListener('drop', function (e) {
      e.preventDefault();
      var ids = [];
      grid.querySelectorAll('[data-image-id]').forEach(function (c) {
        ids.push(c.getAttribute('data-image-id'));
      });
      document.getElementById('zenxAiOrder').value = ids.join(',');
      document.getElementById('zenxAiReorder').submit();
    });
  });
})();
</script>
<?php
require DIR_WS_INCLUDES . 'footer.php';
require DIR_WS_INCLUDES . 'application_bottom.php';
?>
</body>
</html>
