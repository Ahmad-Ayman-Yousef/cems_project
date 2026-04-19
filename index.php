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
<body class="login-body">
  <div class="login-shell">

    <!-- ── Left brand panel ── -->
    <div class="login-brand">
      <a href="index.php" class="brand-logo">
        <img src="assets/images/cems-logo.png" alt="CEMS" class="nav-logo" style="height:34px;width:auto;filter:brightness(0) invert(1);">
      </a>

      <div class="brand-content">
        <h1 class="brand-headline">Manage clubs &amp;<br>events with ease.</h1>
        <p class="brand-tagline">Alfaisal University's all-in-one platform for club registrations, event management, and student engagement.</p>
        <div class="brand-pills">
          <span class="brand-pill">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Club Management
          </span>
          <span class="brand-pill">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
            Event Scheduling
          </span>
          <span class="brand-pill">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            Real-time Analytics
          </span>
        </div>
      </div>

      <div class="brand-footer">&copy; 2026 Alfaisal University &mdash; All rights reserved.</div>
    </div>

    <!-- ── Right form panel ── -->
    <div class="login-form-panel">
      <div class="login-form-wrap">

        <!-- Mobile-only logo -->
        <div class="mobile-logo">
          <img src="assets/images/cems-logo.png" alt="CEMS" style="height:30px;width:auto;">
        </div>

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
    </div>

  </div><!-- /.login-shell -->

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
    // Show mobile logo on small screens
    if (window.innerWidth <= 820) {
      var ml = document.querySelector('.mobile-logo');
      if (ml) ml.style.display = 'flex';
    }
  </script>
</body>
</html>
