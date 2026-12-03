<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign Out | <?= siteText('site_name') ?></title>
  <link rel="stylesheet" href="assets/css/style.css" />
  <?php renderStorefrontHead(false); ?>
</head>
<body>
  <?php renderCustomerHeader(); ?>
  <main id="main" class="auth-main">
    <div class="auth-shell auth-confirmation">
      <h1 class="auth-heading" id="signOutTitle">Sign out of <?= siteText('site_name') ?>?</h1>
      <?php if (http_response_code() === 403): ?>
        <p class="status-banner" data-flash data-notice="error" role="alert">This form expired. Please try again.</p>
      <?php endif; ?>
      <form class="auth-confirmation-actions" method="post" aria-labelledby="signOutTitle">
        <input type="hidden" name="logout_token" value="<?php echo $_SESSION['bloomco_logout_token']; ?>" />
        <button type="submit" class="btn-rose">Sign out</button>
        <a href="index.php" class="auth-cancel">Cancel</a>
      </form>
    </div>
  </main>
</body>
</html>
