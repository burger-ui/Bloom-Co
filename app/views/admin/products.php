<?php
$e = static fn($value): string => siteEscape((string)$value);
$money = static fn($value): string => '₱' . number_format((float)$value, 2);
$renderOptions = static function (array $choices, string $current) use ($e): void {
    if ($current !== '' && !in_array($current, $choices, true)) {
        array_unshift($choices, $current);
    }
    foreach ($choices as $choice) {
        echo '<option value="', $e($choice), '"', $choice === $current ? ' selected' : '', '>', $e($choice), '</option>';
    }
};
$user = $_SESSION['bloomco_user'] ?? [];
$initial = mb_strtoupper(mb_substr((string)($user['name'] ?? 'A'), 0, 1, 'UTF-8'), 'UTF-8');
$sortOptions = ['newest' => 'Newest', 'price-asc' => 'Price: L-H', 'price-desc' => 'Price: H-L'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Products — Admin Dashboard | <?= siteText('site_name') ?></title>
  <?php renderStorefrontHead(false); ?>
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-products.css') ?>" />
</head>
<body class="ap-body">
<div class="ap-shell">

  <?php renderAdminSidebar('products'); ?>

  <main class="ap-main" id="main">
    <header class="ap-topbar">
      <a class="ap-btn ap-btn-primary" href="<?= $e($listUrl(['edit' => 0])) ?>">+ Add Product</a>
      <div class="ap-search">
        <label for="apSearch" class="ap-sr-only">Search products</label>
        <input type="search" id="apSearch" name="q" form="filterForm" maxlength="100" placeholder="Search products.." value="<?= $e($filters['q']) ?>" />
      </div>
      <div class="ap-user"><span class="ap-avatar" aria-hidden="true"><?= $e($initial) ?></span><span><?= $e($user['name'] ?? 'Admin') ?></span></div>
    </header>

    <?php if ($notice !== ''): ?><p class="ap-alert ap-alert-ok" role="status"><?= $e($notice) ?></p><?php endif; ?>
    <?php if ($error !== '' && $form === null): ?><p class="ap-alert ap-alert-error" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <section class="ap-filters" aria-label="Filter products">
      <form id="filterForm" method="get" action="admin_products.php">
        <?php if ($filters['sort'] !== 'newest'): ?><input type="hidden" name="sort" value="<?= $e($filters['sort']) ?>" /><?php endif; ?>
        <label>Category
          <select name="category">
            <option value="">All Categories</option>
            <?php $renderOptions($categories, $filters['category']); ?>
          </select>
        </label>
        <label>Stock
          <select name="stock">
            <option value="">All Stock Status</option>
            <?php foreach (['available' => 'Available', 'sold-out' => 'Sold Out', 'hidden' => 'Hidden'] as $value => $label): ?>
              <option value="<?= $e($value) ?>" <?= $filters['stock'] === $value ? 'selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <noscript><button type="submit" class="ap-btn ap-btn-ghost">Apply</button></noscript>
      </form>
      <div class="ap-sort" role="group" aria-label="Sort by">
        <span>Sort by:</span>
        <?php foreach ($sortOptions as $value => $label): ?>
          <a href="<?= $e($listUrl(['sort' => $value])) ?>" class="<?= $filters['sort'] === $value ? 'is-active' : '' ?>"><?= $e($label) ?></a>
        <?php endforeach; ?>
      </div>
    </section>

    <p class="ap-count" role="status">Showing <?= count($products) ?> of <?= (int)$totalProducts ?> products</p>

    <div class="ap-table-wrap">
      <table class="ap-table">
        <thead>
          <tr>
            <th scope="col">#</th><th scope="col">Image</th><th scope="col">Product Name</th><th scope="col">Category</th>
            <th scope="col">Regular Price</th><th scope="col">Stock</th><th scope="col">Status</th><th scope="col">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php if (!$products): ?>
          <tr><td colspan="8" class="ap-empty">No products match these filters. <a href="admin_products.php">Clear filters</a> or <a href="<?= $e($listUrl(['edit' => 0])) ?>">add a product</a>.</td></tr>
        <?php endif; ?>
        <?php foreach ($products as $index => $product): ?>
          <?php [$statusLabel, $statusClass] = productAdminStatus($product); ?>
          <tr>
            <td><?= $index + 1 ?></td>
            <td><img class="ap-thumb" src="<?= $e(isSiteImagePath((string)$product['image_path']) ? $product['image_path'] : 'images/peony.jpg') ?>" alt="" width="56" height="56" loading="lazy" /></td>
            <td class="ap-name"><?= $e($product['name']) ?></td>
            <td><?= $e(catalogOccasionLabel((string)$product['occasion'])) ?></td>
            <td><?= $e($money($product['price_php'])) ?></td>
            <td><?= $product['stock_quantity'] === null ? '<span class="ap-muted">Not tracked</span>' : (int)$product['stock_quantity'] ?></td>
            <td><span class="ap-chip ap-chip-<?= $e($statusClass) ?>"><?= $e($statusLabel) ?></span></td>
            <td class="ap-actions">
              <a class="ap-btn ap-btn-ghost" href="<?= $e($listUrl(['edit' => (int)$product['id']])) ?>">Edit</a>
              <form method="post" action="<?= $e($listUrl()) ?>">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" />
                <input type="hidden" name="action" value="toggle_visibility" />
                <input type="hidden" name="id" value="<?= (int)$product['id'] ?>" />
                <button type="submit" class="ap-btn ap-btn-ghost"><?= (int)$product['is_active'] ? 'Hide' : 'Show' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>

  <?php if ($form !== null): ?>
    <a class="ap-backdrop" href="<?= $e($listUrl()) ?>" aria-label="Close panel"></a>
    <aside class="ap-panel" aria-labelledby="panelTitle">
      <div class="ap-panel-head">
        <h2 id="panelTitle">Add / Edit</h2>
        <div>
          <button type="submit" form="productForm" class="ap-btn ap-btn-primary">Save Changes</button>
          <a class="ap-btn ap-btn-ghost" href="<?= $e($listUrl()) ?>">Cancel</a>
        </div>
      </div>
      <p class="ap-panel-sub"><?= (int)$form['id'] > 0 ? 'Edit Product: <strong>' . $e($form['name']) . '</strong>' : 'New product' ?></p>
      <?php if ($error !== ''): ?><p class="ap-alert ap-alert-error" role="alert"><?= $e($error) ?></p><?php endif; ?>

      <form id="productForm" method="post" action="<?= $e($listUrl(['edit' => (int)$form['id']])) ?>">
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" />
        <input type="hidden" name="action" value="save" />
        <input type="hidden" name="id" value="<?= (int)$form['id'] ?>" />
        <input type="hidden" name="previous_stock" value="<?= $e($form['previous_stock']) ?>" />

        <label class="ap-field">Product Name
          <input type="text" name="name" maxlength="120" required value="<?= $e($form['name']) ?>" />
        </label>
        <label class="ap-field">Description
          <textarea name="subtitle" rows="3" maxlength="255" required><?= $e($form['subtitle']) ?></textarea>
        </label>
        <label class="ap-field">Category
          <select name="occasion" required>
            <option value="">Choose a category</option>
            <?php $renderOptions($productChoices['occasion'], (string)$form['occasion']); ?>
          </select>
        </label>
        <div class="ap-row">
          <label class="ap-field">Flower type
            <select name="flower_type" required>
              <option value="">Choose</option>
              <?php $renderOptions($productChoices['flower_type'], (string)$form['flower_type']); ?>
            </select>
          </label>
          <label class="ap-field">Product type
            <select name="product_type" required>
              <option value="">Choose</option>
              <?php $renderOptions($productChoices['product_type'], (string)$form['product_type']); ?>
            </select>
          </label>
        </div>
        <label class="ap-field">Tag
          <input type="text" name="tag" maxlength="60" required value="<?= $e($form['tag']) ?>" />
        </label>
        <label class="ap-field">Care instructions
          <textarea name="care_instructions" rows="2" maxlength="255" required><?= $e($form['care_instructions']) ?></textarea>
        </label>

        <div class="ap-row">
          <label class="ap-field">Regular Price (₱)
            <input type="text" name="price_php" inputmode="decimal" maxlength="11" required value="<?= $e($form['price_php']) ?>" />
          </label>
          <label class="ap-field">Stock Quantity
            <input type="number" name="stock_quantity" min="0" step="1" value="<?= $e($form['stock_quantity']) ?>" />
          </label>
        </div>
        <p class="ap-hint">Leave stock blank if you don't want to track it. At 0, the product shows as Sold Out.</p>

        <label class="ap-field">Sale Price (₱)
          <input type="text" name="sale_price_php" inputmode="decimal" maxlength="11" value="<?= $e($form['sale_price_php']) ?>" />
        </label>
        <p class="ap-hint">Leave blank for no sale. It must be lower than the regular price.</p>

        <fieldset class="ap-checks">
          <legend>Stock Status</legend>
          <label><input type="checkbox" name="is_active" value="1" <?= (int)$form['is_active'] ? 'checked' : '' ?> /> Visible in the store (uncheck to hide)</label>
        </fieldset>
        <fieldset class="ap-checks">
          <legend>Labels</legend>
          <label><input type="checkbox" name="is_featured" value="1" <?= (int)$form['is_featured'] ? 'checked' : '' ?> /> Featured on homepage</label>
          <label><input type="checkbox" name="is_best_seller" value="1" <?= (int)$form['is_best_seller'] ? 'checked' : '' ?> /> Best Seller</label>
          <label><input type="checkbox" name="is_florist_pick" value="1" <?= (int)$form['is_florist_pick'] ? 'checked' : '' ?> /> Florist Pick</label>
          <label><input type="checkbox" name="available_tomorrow" value="1" <?= (int)$form['available_tomorrow'] ? 'checked' : '' ?> /> Available Tomorrow</label>
        </fieldset>

        <div class="ap-field">
          <label for="imagePicker">Photo</label>
          <?php $currentImage = (string)$form['image_path']; ?>
          <select id="imagePicker" name="image_path" required>
            <option value="">Choose a photo</option>
            <?php $renderOptions($images, $currentImage); ?>
          </select>
          <img id="imagePreview" class="ap-preview" src="<?= $e($currentImage !== '' ? $currentImage : 'images/peony.jpg') ?>" alt="Selected photo preview" width="96" height="96" />
        </div>
      </form>
    </aside>
  <?php endif; ?>

</div>
<script>
  document.querySelectorAll('#filterForm select').forEach(function (select) {
    select.addEventListener('change', function () { select.form.submit(); });
  });
  var picker = document.getElementById('imagePicker');
  var preview = document.getElementById('imagePreview');
  if (picker && preview) {
    picker.addEventListener('change', function () { if (picker.value) { preview.src = picker.value; } });
  }
</script>
</body>
</html>
