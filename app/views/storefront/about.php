<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>About Us — <?= siteText('site_name') ?></title>
  <link rel="stylesheet" href="assets/css/style.css" />
  <?php renderStorefrontHead(); ?>
</head>
<body data-page="about">
  <?php renderCustomerHeader('about.php', true); ?>
  <main id="main" class="store-main">

  <section class="section-wrap page-section">
    <div class="story-feature">
      <div class="story-copy">
        <h1 class="section-heading"><?= siteText('about_title') ?></h1>
        <p><?= siteLines('about_story') ?></p>
        <a href="products.php" class="btn-rose">Browse Bouquets</a>
      </div>
      <a class="store-feature-photo" href="<?= siteText('about_image') ?>" data-gallery-photo="BloomCo flowers" aria-label="Enlarge the featured flower photo">
        <img src="<?= siteText('about_image') ?>" alt="">
      </a>
    </div>
    <div class="info-grid">
      <div class="info-box">
        <h2 class="section-heading" style="font-size: 1.55rem; margin-bottom: 0.65rem;"><?= siteText('about_story_title') ?></h2>
        <p class="fav-quote"><?= siteLines('about_quote') ?></p>
        <div class="shop-perks"><?php renderSitePerks('about_perks'); ?></div>
      </div>

      <div class="info-box">
        <h2 class="section-heading" style="font-size: 1.55rem; margin-bottom: 0.65rem;"><?= siteText('about_care_title') ?></h2>
        <p style="font-size: 0.98rem; color: var(--ink-muted); margin-bottom: 0.85rem;"><?= siteLines('about_care') ?></p>
        <div class="shop-perks"><?php renderSitePerks('about_care_perks'); ?></div>
      </div>
    </div>
  </section>

  <section class="section-wrap">
    <div class="info-grid editorial-grid">
      <?php if (siteSettings()['about_history'] !== ''): ?>
        <article class="info-box">
          <h2 class="section-heading">Our History</h2>
          <p><?= siteLines('about_history') ?></p>
        </article>
      <?php endif; ?>
      <article class="info-box">
        <h2 class="section-heading">Meet the Florists</h2>
        <p><?= siteSettings()['about_team'] !== '' ? siteLines('about_team') : 'Meet the people behind your bouquet by getting in touch with the studio.' ?></p>
      </article>
      <article class="info-box">
        <h2 class="section-heading">Our Freshness Promise</h2>
        <p><?= siteLines('about_promise') ?></p>
        <p><a href="contact.php">Contact the studio</a> <?php renderSiteLinks(['contact_facebook' => 'Facebook', 'contact_instagram' => 'Instagram', 'contact_tiktok' => 'TikTok']); ?></p>
      </article>
    </div>
  </section>
  <?php
  $gallery = [];
  foreach (preg_split('/\R/', siteSettings()['about_gallery']) as $line) {
      [$image, $caption] = array_pad(explode('|', $line, 2), 2, 'Past bouquet arrangement');
      $image = trim($image);
      if (isSiteImagePath($image)) {
          $gallery[] = [$image, trim($caption)];
      }
  }
  ?>
  <?php if ($gallery): ?>
    <section class="section-wrap">
      <h2 class="section-heading">Past Work</h2>
      <div class="info-grid editorial-grid">
        <?php foreach ($gallery as [$image, $caption]): ?>
          <figure class="info-box gallery-photo">
            <a class="store-feature-photo" href="<?= siteEscape($image) ?>" data-gallery-photo="<?= siteEscape($caption) ?>" aria-label="Enlarge <?= siteEscape($caption) ?>">
              <img src="<?= siteEscape($image) ?>" alt="" loading="lazy">
            </a>
            <figcaption><?= siteEscape($caption) ?></figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <?php if (($aboutExtra = contentPageHtml('about')) !== ''): ?>
    <section class="section-wrap"><div class="info-box site-richtext"><?= $aboutExtra ?></div></section>
  <?php endif; ?>

  </main>
  <dialog class="store-dialog gallery-dialog" id="storeGallery" aria-labelledby="storeGalleryTitle">
    <div class="store-dialog-header">
      <h2 id="storeGalleryTitle">BloomCo flowers</h2>
      <button type="button" class="store-close" data-close-dialog aria-label="Close photo" autofocus>&times;</button>
    </div>
    <img src="<?= siteText('about_image') ?>" alt="">
    <div class="gallery-controls">
      <button type="button" class="view-all-link" data-gallery-step="-1">Previous photo</button>
      <button type="button" class="view-all-link" data-gallery-step="1">Next photo</button>
    </div>
  </dialog>
  <?php renderStorefrontFooter(); ?>
  <?php renderShoppingTools(); ?>
</body>
</html>
