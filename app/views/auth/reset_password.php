<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reset password | <?= siteText('site_name') ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="stylesheet" href="assets/css/customer-account.css">
  <?php renderStorefrontHead(false); ?>
</head>
<body>
  <?php renderCustomerHeader(); ?>
  <main id="main" class="customer-account">
    <nav class="customer-nav"><a href="login.php">Back to sign in</a></nav>
    <h1 class="section-heading">Reset password</h1>
    <?php if ($notice): ?><p class="status-banner" data-flash data-notice="success" role="status"><?= siteEscape($notice) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="status-banner" data-flash data-notice="error" role="alert"><?= siteEscape($error) ?></p><?php endif; ?>
    <?php if ($showForm): ?>
      <form class="customer-form customer-panel" method="post" action="reset_password.php">
        <input type="hidden" name="csrf" value="<?= siteEscape($csrf) ?>">
        <?php if ($token !== ''): ?>
          <input type="hidden" name="token" value="<?= siteEscape($token) ?>">
          <label>New password <input type="password" name="password" autocomplete="new-password" required minlength="8" maxlength="72"></label>
          <button type="submit" class="btn-rose">Save new password</button>
        <?php else: ?>
          <label>Email address <input type="email" name="email" autocomplete="email" required maxlength="254"></label>
          <button type="submit" class="btn-rose">Send reset link</button>
        <?php endif; ?>
      </form>
    <?php endif; ?>
  </main>
</body>
</html>
