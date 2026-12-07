<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Shop Bouquets — <?= siteText('site_name') ?></title>
  <link rel="stylesheet" href="assets/css/style.css" />
  <link rel="stylesheet" href="assets/css/catalog.css" />
  <?php renderStorefrontHead(); ?>
</head>
<body data-page="products">
  <?php renderCustomerHeader('products.php', true); ?>
  <main id="main" class="store-main">

  <section class="section-wrap page-section shop-page" id="shop">
    <div class="shop-intro">
      <div class="shop-intro-heading">
        <h1 class="section-heading"><?= siteText('shop_title') ?></h1>
        <div class="shop-search-control" role="search" aria-label="Bouquets">
          <label for="catalogSearch">Search bouquets</label>
          <input type="search" id="catalogSearch" name="q" form="catalogFilters" placeholder="Try roses or birthday" />
        </div>
      </div>
      <div class="shop-occasions" id="occasions">
        <h2><?= siteText('occasion_title') ?></h2>
        <div class="occasion-chips"><?php renderOccasions(true); ?></div>
      </div>
    </div>
    <div class="shop-layout">
      <div class="catalog-toolbar">
        <button type="button" class="catalog-filter-toggle" id="shopFilterToggle" aria-controls="shopFilterDisclosure" aria-expanded="true" hidden>
          Filters <span id="catalogFilterCount"></span>
        </button>
        <p class="catalog-result-count" id="catalogResultCount" role="status"></p>
        <label class="catalog-sort" for="catalogSort">
          <span>Sort</span>
          <select id="catalogSort" name="sort" form="catalogFilters">
            <option value="">Recommended</option>
            <option value="price-asc">Price, low to high</option>
            <option value="price-desc">Price, high to low</option>
            <option value="newest">Newest</option>
            <option value="best">Best selling</option>
            <option value="sale">On sale</option>
          </select>
        </label>
      </div>
      <div class="shop-filter-disclosure" id="shopFilterDisclosure">
        <form id="catalogFilters" class="catalog-filters" aria-label="Filter bouquets">
          <?php foreach ([
              'occasion' => ['Occasion', catalogOccasions()],
              'flower' => ['Flower type', catalogFlowerTypes()],
              'product' => ['Product type', catalogProductTypes()]
          ] as $key => [$heading, $values]): ?>
            <label><?= siteEscape($heading) ?>
              <select name="<?= $key ?>">
                <option value="">All</option>
                <?php foreach ($values as $value): ?>
                  <option value="<?= siteEscape($value) ?>"><?= siteEscape($value) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          <?php endforeach; ?>
          <label>Special
            <select name="special">
              <option value="">All</option>
              <option value="best">Best Sellers</option>
              <option value="new">New Arrivals</option>
              <option value="sale">On Sale</option>
            </select>
          </label>
          <label>Availability
            <select name="availability">
              <option value="">All</option>
              <option value="in-stock">In stock</option>
              <option value="sold-out">Sold out</option>
            </select>
          </label>
          <button type="reset" class="view-all-link">Reset filters</button>
        </form>
      </div>
      <section class="shop-results" aria-labelledby="shopResultsTitle">
        <h2 class="store-sr-only" id="shopResultsTitle">Bouquet results</h2>
        <div class="catalog-active-filters" id="catalogActiveFilters" role="group" aria-label="Active filters"></div>
        <div class="bestseller-grid" id="bestsellerGrid"></div>
        <noscript><p class="store-empty">Enable JavaScript to browse and filter bouquets.</p></noscript>
      </section>
    </div>
  </section>

  </main>
  <?php renderStorefrontFooter(); ?>
  <?php renderShoppingTools(); ?>
</body>
</html>
