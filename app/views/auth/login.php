<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Sign In — <?= siteText('site_name') ?></title>
  <link rel="stylesheet" href="assets/css/style.css" />
  <?php renderStorefrontHead(); ?>
  <script src="<?= storeAsset('assets/js/auth.js') ?>" defer></script>
</head>
<body data-page="login">
  <?php renderCustomerHeader('', true); ?>

  <main id="main" class="auth-main auth-landing">
    <div class="auth-photo" aria-hidden="true"><img src="<?= siteText('home_image') ?>" alt="" /></div>
    <div class="auth-shell">
      <h1 class="auth-heading"><?= siteText('login_title') ?></h1>
      <p class="auth-sub">Sign in or create an account for faster bouquet orders.</p>

      <?php if ($statusMsg !== ''): ?>
        <p class="status-banner" data-flash data-notice="<?= $statusType ?>" role="<?= $statusType === 'error' ? 'alert' : 'status' ?>"><?= siteEscape($statusMsg) ?></p>
      <?php elseif ($needsAdmin): ?>
        <p class="status-banner" data-notice="info">Sign in with an administrator account to open the dashboard.</p>
      <?php elseif ($needsOrders): ?>
        <p class="status-banner" data-notice="info">Sign in to view your orders.</p>
      <?php endif; ?>

      <nav class="auth-tabs" aria-label="Account access">
        <a href="login.php<?= $needsAdmin ? '?admin=1' : ($needsOrders ? '?orders=1' : '') ?>" class="auth-tab-btn" data-auth-mode="signin" <?= $mode === 'signin' ? 'aria-current="page"' : '' ?>>Sign in</a>
        <a href="login.php?mode=signup<?= $needsAdmin ? '&amp;admin=1' : ($needsOrders ? '&amp;orders=1' : '') ?>" class="auth-tab-btn" data-auth-mode="signup" <?= $mode === 'signup' ? 'aria-current="page"' : '' ?>>Create account</a>
      </nav>

      <form method="POST" action="login.php<?= $needsOrders ? '?orders=1' : '' ?>" id="authForm">
        <input type="hidden" name="auth_token" value="<?php echo $_SESSION['bloomco_auth_token']; ?>" />
        <input type="hidden" name="auth_mode" id="authModeInput" value="<?php echo $mode; ?>" />

        <div class="input-group" id="fullNameGroup" <?= $mode === 'signup' ? '' : 'hidden' ?>>
          <label for="fullNameInput">Full name</label>
          <input type="text" id="fullNameInput" name="full_name" maxlength="150" autocomplete="name" <?= $mode === 'signup' ? 'required' : '' ?> />
        </div>

        <div class="input-group">
          <label for="emailInput">Email</label>
          <input type="email" id="emailInput" name="email" maxlength="254" autocomplete="username" required placeholder="you@example.com" />
        </div>

        <div class="input-group" style="margin-bottom: 0;">
          <label for="passwordInput">Password</label>
          <div class="pwd-field">
            <input type="password" id="passwordInput" name="password" required autocomplete="<?php echo $mode === 'signup' ? 'new-password' : 'current-password'; ?>" placeholder="Password" />
            <button type="button" class="pwd-eye" id="togglePwdBtn" aria-label="Show password" aria-controls="passwordInput" hidden>Show</button>
          </div>
        </div>

        <a href="reset_password.php" class="forgot-link">Forgot Password?</a>

        <button type="submit" class="btn-rose" id="authSubmit"><?= $mode === 'signup' ? 'Create account' : 'Sign in' ?></button>
      </form>
      <?php if ($guestToken === null): ?>
        <a href="index.php" class="back-link">Continue as Guest</a>
      <?php else: ?>
        <form method="POST" action="logout.php">
          <input type="hidden" name="logout_token" value="<?= siteEscape($guestToken) ?>" />
          <button type="submit" class="back-link">Continue as Guest</button>
        </form>
      <?php endif; ?>
    </div>
  </main>

  <?php renderStorefrontFooter(); ?>
  <?php renderShoppingTools(); ?>
</body>
</html>
