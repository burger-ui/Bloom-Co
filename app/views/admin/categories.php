<?php
$e = static fn($value): string => siteEscape((string)$value);
$user = $_SESSION['bloomco_user'] ?? [];
$initial = mb_strtoupper(mb_substr((string)($user['name'] ?? 'A'), 0, 1, 'UTF-8'), 'UTF-8');
$field = static fn(string $do, int $id = 0): string => '<input type="hidden" name="action" value="category" />'
    . '<input type="hidden" name="do" value="' . $do . '" />'
    . ($id ? '<input type="hidden" name="id" value="' . $id . '" />' : '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Categories — Admin Dashboard | <?= siteText('site_name') ?></title>
  <?php renderStorefrontHead(false); ?>
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-products.css') ?>" />
  <link rel="stylesheet" href="<?= storeAsset('assets/css/admin-manage.css') ?>" />
  <script src="<?= storeAsset('assets/js/admin-manage.js') ?>" defer></script>
</head>
<body class="ap-body">
<div class="ap-shell">
  <?php renderAdminSidebar('categories'); ?>

  <main class="ap-main" id="main">
    <header class="ap-topbar">
      <button type="button" class="ap-btn ap-btn-primary" data-cat-add>+ Add Category</button>
      <div class="ap-search">
        <label for="catSearch" class="ap-sr-only">Search categories</label>
        <input type="search" id="catSearch" maxlength="50" placeholder="Search categories.." autocomplete="off" />
      </div>
      <div class="ap-user"><span class="ap-avatar" aria-hidden="true"><?= $e($initial) ?></span><span><?= $e($user['name'] ?? 'Admin') ?></span></div>
    </header>

    <?php if ($notice !== ''): ?><p class="ap-alert ap-alert-ok" role="status"><?= $e($notice) ?></p><?php endif; ?>
    <?php if ($error !== ''): ?><p class="ap-alert ap-alert-error" role="alert"><?= $e($error) ?></p><?php endif; ?>

    <div class="am-cat-layout">
      <section aria-label="Categories">
        <ul class="am-cat-list" id="catList">
          <?php foreach ($categories as $category):
            $id = (int)$category['id'];
            $total = (int)$category['total'];
            $visible = (int)$category['is_visible'] === 1;
            ?>
            <li class="am-cat-row" data-cat-row data-name="<?= $e($category['name']) ?>">
              <span class="am-cat-name"><?= $e($category['name']) ?></span>
              <button type="button" class="am-count" data-assign-cat="<?= $id ?>" title="Assign products to this category"><?= $total ?> <?= $total === 1 ? 'Product' : 'Products' ?></button>

              <form method="post" action="admin_categories.php" class="am-switch-form">
                <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" />
                <?= $field('toggle', $id) ?>
                <button type="submit" class="am-switch" role="switch" aria-checked="<?= $visible ? 'true' : 'false' ?>" aria-label="Show <?= $e($category['name']) ?> in the store"><span class="am-switch-knob"></span></button>
                <span class="am-switch-label"><?= $visible ? 'Visible' : 'Hidden' ?></span>
              </form>

              <button type="button" class="ap-btn am-btn-sage" data-cat-rename data-id="<?= $id ?>" data-name="<?= $e($category['name']) ?>">Rename</button>

              <span class="am-tip">
                <form method="post" action="admin_categories.php" data-confirm="Delete the category “<?= $e($category['name']) ?>”?">
                  <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" />
                  <?= $field('delete', $id) ?>
                  <?php if ($total > 0): ?>
                    <button type="button" class="ap-btn am-btn-delete" aria-disabled="true" aria-describedby="tip-<?= $id ?>">Delete</button>
                  <?php else: ?>
                    <button type="submit" class="ap-btn am-btn-delete">Delete</button>
                  <?php endif; ?>
                </form>
                <?php if ($total > 0): ?>
                  <span class="am-tip-text" role="tooltip" id="tip-<?= $id ?>">⚠ Cannot delete categories with assigned products.</span>
                <?php endif; ?>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
        <p class="ap-empty" id="catEmpty" <?= $categories ? 'hidden' : '' ?>>No categories found.</p>
      </section>

      <aside class="am-assign" aria-labelledby="assignTitle">
        <h2 id="assignTitle">Select a category to assign products</h2>
        <form method="post" action="admin_categories.php" id="assignForm">
          <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" />
          <input type="hidden" name="action" value="category" />
          <input type="hidden" name="do" value="assign" />

          <label class="am-label" for="assignCategory">Select Category</label>
          <select id="assignCategory" name="id" required>
            <option value="">Choose a category</option>
            <?php foreach ($categories as $category): ?>
              <option value="<?= (int)$category['id'] ?>" data-name="<?= $e($category['name']) ?>"><?= $e($category['name']) ?></option>
            <?php endforeach; ?>
          </select>

          <span class="am-label">Select Products <span class="ap-muted" id="assignSummary"></span></span>
          <div class="am-chips" id="assignChips" aria-live="polite"></div>

          <label class="ap-sr-only" for="assignSearch">Search products</label>
          <input type="search" id="assignSearch" placeholder="Search products.." autocomplete="off" />
          <div class="am-product-list" id="assignList">
            <?php foreach ($products as $product): ?>
              <label data-product-name="<?= $e($product['name']) ?>">
                <input type="checkbox" name="products[]" value="<?= (int)$product['id'] ?>" data-name="<?= $e($product['name']) ?>" data-occasion="<?= $e($product['occasion']) ?>" />
                <?= $e($product['name']) ?>
                <small><?= $e(catalogOccasionLabel((string)$product['occasion'])) ?></small>
              </label>
            <?php endforeach; ?>
          </div>
          <p class="ap-hint">A product belongs to one category. Checking it here moves it into the selected category.</p>
          <button type="submit" class="ap-btn am-btn-sage am-block" id="assignSave" disabled>Save</button>
        </form>
      </aside>
    </div>
  </main>
</div>

<dialog class="am-dialog" id="nameDialog" aria-labelledby="nameDialogTitle">
  <form method="post" action="admin_categories.php">
    <h2 id="nameDialogTitle">Add category</h2>
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>" />
    <input type="hidden" name="action" value="category" />
    <input type="hidden" name="do" value="add" />
    <input type="hidden" name="id" value="" />
    <label class="am-label" for="nameInput">Category name</label>
    <input type="text" id="nameInput" name="name" maxlength="50" required autocomplete="off" />
    <div class="am-dialog-actions">
      <button type="submit" class="ap-btn ap-btn-primary">Save</button>
      <button type="button" class="ap-btn ap-btn-ghost" data-close-dialog>Cancel</button>
    </div>
  </form>
</dialog>
</body>
</html>
