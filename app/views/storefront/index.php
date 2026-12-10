<?php
/**
 * Home page view. Variables are provided by app/controllers/storefront/index.php.
 *
 * @var list<array{display_name: string, rating: int|string, comment: string}> $reviews
 * @var string $reviewNotice
 * @var array{id?: int, name?: string, email?: string, role?: string}|null $loggedInUser
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= siteText('site_name') ?> — Elegant Blooms for Every Moment</title>
  <link rel="stylesheet" href="assets/css/style.css" />
  <link rel="stylesheet" href="assets/css/catalog.css" />
  <?php renderStorefrontHead(); ?>
</head>
<body data-page="home">
  <?php renderCustomerHeader('index.php', true); ?>
  <?php renderAnnouncementBanner(); ?>
  <div class="cursor-petals-layer" id="cursorPetalsLayer" aria-hidden="true"></div>
  <main id="main" class="store-main">

  <div class="store-hero-shell">
    <section class="hero" id="home">
      <div class="hero-copy">
        <p class="hero-eyebrow"><?= siteText('home_eyebrow') ?></p>
        <h1><?= siteLines('home_title') ?></h1>
        <p class="hero-note"><?= siteLines('home_description') ?></p>
        <div class="store-hero-actions">
          <a href="products.php" class="btn-rose"><?= siteText('home_button') ?></a>
          <a href="#occasions" class="store-hero-occasion-link">Shop by occasion</a>
        </div>
      </div>

      <div class="hero-image-wrap">
        <div class="hero-organic-frame">
          <img src="<?= siteText('home_image') ?>" alt="<?= siteText('home_image_alt') ?>" fetchpriority="high" />
        </div>
      </div>
    </section>
  </div>

  <section class="section-wrap home-collections">
    <h2 class="store-sr-only">Bouquet collections</h2>
    <nav class="collection-nav" aria-label="Bouquet collections">
      <a href="#shop" data-collection><?= siteText('home_catalog_heading') ?></a>
      <a href="#featured" data-collection>Featured</a>
      <a href="#sale" data-collection>Sale</a>
    </nav>
    <section class="collection-panel" id="shop" data-collection-panel aria-label="<?= siteText('home_catalog_heading') ?>">
      <div class="bestseller-grid" id="bestsellerGrid" aria-live="polite"></div>
      <div class="bestsellers-bar">
        <a href="products.php?special=best#shop" class="view-all-link">Shop all best sellers</a>
        <div class="carousel-controls">
          <button type="button" class="arrow-btn" id="prevPageBtn" aria-label="Previous bouquets" aria-controls="bestsellerGrid">&lsaquo;</button>
          <button type="button" class="arrow-btn" id="nextPageBtn" aria-label="Next bouquets" aria-controls="bestsellerGrid">&rsaquo;</button>
        </div>
      </div>
    </section>

    <section class="collection-panel" id="featured" data-collection-panel aria-label="Featured bouquets">
      <div class="bestseller-grid" id="featuredGrid"></div>
      <div class="bestsellers-bar">
        <a href="products.php" class="view-all-link">Shop bouquets</a>
      </div>
    </section>

    <section class="collection-panel" id="sale" data-collection-panel aria-label="Sale bouquets">
      <div class="bestseller-grid" id="saleGrid"></div>
      <div class="bestsellers-bar">
        <a href="products.php?special=sale" class="view-all-link">Shop the sale</a>
      </div>
    </section>
  </section>

  <section class="section-wrap home-occasions" id="occasions">
    <h2 class="section-heading"><?= siteText('occasion_title') ?></h2>
    <div class="occasion-row">
      <?php renderOccasions(); ?>
    </div>
  </section>

  <section class="section-wrap" id="reviews">
    <h2 class="section-heading">Customer reviews</h2>
    <?php if ($reviewNotice !== ''): ?><p class="status-banner" role="status" data-flash data-notice="info"><?= siteEscape($reviewNotice) ?></p><?php endif; ?>
    <?php if (!$reviews): ?><p class="store-empty">No reviews have been published yet.</p><?php endif; ?>
    <div class="review-grid">
      <?php foreach ($reviews as $review): ?>
        <figure class="info-box">
          <figcaption><strong><?= siteEscape($review['display_name']) ?></strong> · <?= (int)$review['rating'] ?>/5</figcaption>
          <blockquote><?= nl2br(siteEscape($review['comment'])) ?></blockquote>
        </figure>
      <?php endforeach; ?>
    </div>
    <?php if (!empty($loggedInUser['id'])): ?>
      <details class="info-box review-form">
        <summary>Write a review</summary>
        <form method="post" action="review.php">
          <input type="hidden" name="csrf" value="<?= siteEscape($_SESSION['bloomco_review_csrf']) ?>" />
          <label>Display name <input name="display_name" maxlength="150" required /></label>
          <label>Rating
            <select name="rating" required>
              <option value="">Select a rating</option>
              <?php for ($rating = 5; $rating > 0; $rating--): ?>
                <option value="<?= $rating ?>"><?= $rating ?>/5</option>
              <?php endfor; ?>
            </select>
          </label>
          <label>Review <textarea id="reviewComment" name="comment" rows="4" maxlength="1200" required></textarea></label>
          <span class="store-counter" data-count-for="reviewComment"></span>
          <button class="btn-rose" type="submit">Submit review</button>
        </form>
      </details>
    <?php else: ?>
      <a href="login.php" class="view-all-link">Sign in to write a review</a>
    <?php endif; ?>
  </section>

  </main>
  <?php renderStorefrontFooter(); ?>
  <?php renderShoppingTools(); ?>
</body>
</html>
