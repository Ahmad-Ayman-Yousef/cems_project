<?php
session_start();
// If already logged in, redirect to their dashboard
if (!empty($_SESSION['user_id'])) {
    $url = match ($_SESSION['user_role'] ?? '') {
        'system_admin'    => 'admin/dashboard.php',
        'club_admin'      => 'club/dashboard.php',
        'event_organizer' => 'organizer/dashboard.php',
        default           => 'student/dashboard.php',
    };
    header("Location: $url");
    exit;
}
$error = htmlspecialchars($_GET['error'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>CEMS | Sign In</title>
  <link rel="stylesheet" href="assets/css/style.css?v=6">
</head>
<body class="login-body login-centered">

  <!-- Full-page background -->
  <div class="login-bg-overlay"></div>

  <!-- Centered login card -->
  <div class="login-card-wrap">

      <!-- Logo above the card -->
      <div class="login-card-logo">
        <img src="assets/images/cems-logo.png" alt="CEMS" class="login-logo-img">
      </div>

    <div class="login-card">

      <h1 class="login-title">Welcome back</h1>
      <p class="login-sub">Sign in to your Alfaisal University account.</p>

      <?php if ($error): ?>
        <div class="login-alert" role="alert">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          <?= $error ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php" autocomplete="on">
        <div class="login-field">
          <label for="email">Email address</label>
          <input id="email" name="email" type="email"
                 placeholder="name@alfaisal.edu" required autocomplete="username"/>
        </div>

        <div class="login-field">
          <label for="password">Password</label>
          <div class="pw-wrap">
            <input id="password" name="password" type="password"
                   placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                   required autocomplete="current-password"/>
            <button type="button" class="pw-toggle" id="togglePassword">Show</button>
          </div>
        </div>

        <div class="login-row">
          <label class="login-checkbox">
            <input type="checkbox" name="remember" value="1" />
            <span>Remember me</span>
          </label>
        </div>

        <button type="submit" class="login-submit">Sign In</button>

        <p class="login-help">
          Need access? Contact your club admin or system administrator.
        </p>
      </form>

    </div>
    <p class="login-card-footer">&copy; 2026 Alfaisal University &mdash; All rights reserved.</p>
  </div>

  <script src="assets/js/main.js?v=6"></script>
  <script>
    // Password toggle
    var toggleBtn = document.getElementById('togglePassword');
    var pwField   = document.getElementById('password');
    if (toggleBtn && pwField) {
      toggleBtn.addEventListener('click', function() {
        var isText = pwField.type === 'text';
        pwField.type = isText ? 'password' : 'text';
        toggleBtn.textContent = isText ? 'Show' : 'Hide';
      });
    }
  </script>
</body>
</html>
