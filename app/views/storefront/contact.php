<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Contact Us — <?= siteText('site_name') ?></title>
  <link rel="stylesheet" href="assets/css/style.css" />
  <?php renderStorefrontHead(); ?>
</head>
<body data-page="contact">
  <?php renderCustomerHeader('contact.php', true); ?>
  <main id="main" class="store-main">

  <section class="section-wrap page-section">
    <h1 class="section-heading"><?= siteText('contact_title') ?></h1>
    <div class="info-grid contact-grid">
      <div class="info-box">
        <h2 class="section-heading" style="font-size: 1.55rem; margin-bottom: 0.65rem;">Send a Note</h2>

        <?php if ($contactStatus !== ''): ?>
          <p class="status-banner" data-flash data-notice="<?= $contactType ?>" role="<?= $contactType === 'error' ? 'alert' : 'status' ?>"><?= siteEscape($contactStatus) ?></p>
        <?php endif; ?>

        <form method="POST" action="contact.php">
          <input type="hidden" name="contact_token" value="<?= $contactToken ?>" />
          <div class="input-group">
            <label for="cName">Name</label>
            <input type="text" id="cName" name="c_name" required maxlength="150" value="<?= htmlspecialchars($cName, ENT_QUOTES, 'UTF-8') ?>" placeholder="Your name" />
          </div>
          <div class="input-group">
            <label for="cEmail">Email (Optional)</label>
            <input type="email" id="cEmail" name="c_email" maxlength="254" value="<?= htmlspecialchars($cEmail, ENT_QUOTES, 'UTF-8') ?>" placeholder="you@example.com" />
          </div>
          <div class="input-group">
            <label for="inquiryType">Inquiry type</label>
            <select id="inquiryType" name="inquiry_type">
              <?php foreach ($inquiryTypes as $type): ?>
                <option <?= $inquiryType === $type ? 'selected' : '' ?>><?= siteEscape($type) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="input-group">
            <label for="cMsg">Message</label>
            <textarea id="cMsg" name="c_msg" rows="3" required maxlength="5000" placeholder="Card message, delivery date, or custom request..."><?= htmlspecialchars($cMsg, ENT_QUOTES, 'UTF-8') ?></textarea>
            <p class="store-counter" data-count-for="cMsg"></p>
          </div>
          <button type="submit" class="btn-rose">Send Message</button>
        </form>
      </div>

      <div class="info-box contact-studio">
        <h2 class="section-heading" style="font-size: 1.55rem; margin-bottom: 0.65rem;">Studio Details</h2>
        <p style="font-size: 0.98rem; color: var(--ink-muted); margin-bottom: 0.9rem;"><?= siteLines('contact_description') ?></p>
        <?php $address = trim(siteSettings()['contact_address'] . ' ' . siteSettings()['contact_location']); ?>
        <dl class="contact-details">
          <dt>Phone</dt><dd><a href="tel:<?= siteEscape(preg_replace('/[^+0-9]/', '', siteSettings()['contact_phone'])) ?>"><?= siteText('contact_phone') ?></a></dd>
          <dt>Email</dt><dd><a href="mailto:<?= siteEscape(rawurlencode(siteSettings()['contact_email'])) ?>"><?= siteText('contact_email') ?></a></dd>
          <dt>Address</dt><dd><?= siteEscape($address) ?></dd>
          <dt>Hours</dt><dd><?= siteLines('shop_hours') ?></dd>
        </dl>
        <?php $mapLink = siteHttpsUrl('contact_map') ?? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($address); ?>
        <div class="contact-actions">
          <a href="<?= siteEscape($mapLink) ?>" class="btn-rose">View on map</a>
          <?php renderSiteLinks(['contact_messenger' => 'Messenger', 'contact_whatsapp' => 'WhatsApp', 'contact_viber' => 'Viber']); ?>
        </div>
      </div>
    </div>
  </section>

  <section class="section-wrap">
    <h2 class="section-heading">Frequently Asked Questions</h2>
    <div class="info-box faq-panel">
      <?php if (($customFaq = contentPageHtml('faq')) !== ''): ?>
        <div class="site-richtext"><?= $customFaq ?></div>
      <?php else: foreach (['contact_faq_delivery' => 'How does delivery work?', 'contact_faq_substitutions' => 'Can you substitute flowers?', 'contact_faq_refunds' => 'How do I request a refund?'] as $key => $question): ?>
        <details name="contact-faq">
          <summary><?= siteEscape($question) ?></summary>
          <p><?= siteLines($key) ?></p>
        </details>
      <?php endforeach; endif; ?>
    </div>
  </section>

  <?php if (($contactExtra = contentPageHtml('contact')) !== ''): ?>
    <section class="section-wrap"><div class="info-box site-richtext"><?= $contactExtra ?></div></section>
  <?php endif; ?>

  </main>
  <?php renderStorefrontFooter(); ?>
  <?php renderShoppingTools(); ?>
</body>
</html>
