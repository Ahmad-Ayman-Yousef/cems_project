<?php
session_start();
// if already logged in redirect to their dashboard skipping the login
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
// stops injection of HTML charecters through the URL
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

  <!--background behind the form-->
  <div class="login-bg-overlay"></div>

  <!--login form-->
  <div class="login-card-wrap">

      <!--logo-->
      <div class="login-card-logo">
        <img src="assets/images/cems-logo.png" alt="CEMS" class="login-logo-img">
      </div>

    <div class="login-card">

      <h1 class="login-title">Welcome back</h1>
      <p class="login-sub">Sign in to your Alfaisal University account.</p>

      <?php if ($error): ?>
        <div class="login-alert" role="alert">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"/></svg>
          <?= $error ?>
        </div>
      <?php endif; ?>
      
        <!--autocomplete means the user can save the password in the browser-->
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
          Need access? Contact system administrator.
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
