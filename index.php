<?php
session_start();
// if they have already logged in then go to their dashboard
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
  <style>
    /* ── Login page overrides ── */
    body.login-body {
      background: #f8f9fc;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    .login-shell {
      flex: 1;
      display: grid;
      grid-template-columns: 1fr 1fr;
      min-height: 100vh;
    }
    /* Left brand panel */
    .login-brand {
      background: linear-gradient(145deg, #4f46e5 0%, #6366f1 45%, #818cf8 100%);
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      padding: 48px 52px;
      position: relative;
      overflow: hidden;
    }
    .login-brand::before {
      content: '';
      position: absolute;
      width: 420px; height: 420px;
      border-radius: 50%;
      background: rgba(255,255,255,0.06);
      top: -100px; right: -140px;
    }
    .login-brand::after {
      content: '';
      position: absolute;
      width: 280px; height: 280px;
      border-radius: 50%;
      background: rgba(255,255,255,0.05);
      bottom: -80px; left: -60px;
    }
    .brand-logo {
      display: flex;
      align-items: center;
      gap: 12px;
      text-decoration: none;
      position: relative;
      z-index: 1;
    }
    .brand-logo-text {
      font-size: 20px;
      font-weight: 800;
      color: #fff;
      letter-spacing: -0.5px;
    }
    .brand-content {
      position: relative;
      z-index: 1;
    }
    .brand-headline {
      font-size: 36px;
      font-weight: 800;
      color: #fff;
      line-height: 1.2;
      letter-spacing: -0.8px;
      margin-bottom: 16px;
    }
    .brand-tagline {
      font-size: 15px;
      color: rgba(255,255,255,0.78);
      line-height: 1.6;
      max-width: 340px;
    }
    .brand-pills {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;
      margin-top: 32px;
    }
    .brand-pill {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      padding: 8px 14px;
      background: rgba(255,255,255,0.15);
      border: 1px solid rgba(255,255,255,0.22);
      border-radius: 100px;
      font-size: 12px;
      font-weight: 600;
      color: #fff;
      backdrop-filter: blur(4px);
    }
    .brand-pill svg {
      opacity: 0.9;
    }
    .brand-footer {
      font-size: 12px;
      color: rgba(255,255,255,0.5);
      position: relative;
      z-index: 1;
    }
    /* Right form panel */
    .login-form-panel {
      display: flex;
      flex-direction: column;
      justify-content: center;
      align-items: center;
      padding: 48px 40px;
      background: #fff;
    }
    .login-form-wrap {
      width: 100%;
      max-width: 400px;
    }
    .login-form-wrap .login-title {
      font-size: 26px;
      font-weight: 800;
      color: #0f172a;
      letter-spacing: -0.5px;
      margin-bottom: 6px;
    }
    .login-form-wrap .login-sub {
      font-size: 14px;
      color: #64748b;
      margin-bottom: 32px;
    }
    .login-field {
      margin-bottom: 18px;
    }
    .login-field label {
      display: block;
      font-size: 13px;
      font-weight: 600;
      color: #0f172a;
      margin-bottom: 6px;
    }
    .login-field input[type="email"],
    .login-field input[type="password"],
    .login-field input[type="text"] {
      width: 100%;
      height: 44px;
      padding: 0 14px;
      border: 1.5px solid #e2e8f0;
      border-radius: 10px;
      font-size: 14px;
      color: #0f172a;
      background: #f8f9fc;
      outline: none;
      transition: border-color 0.18s, box-shadow 0.18s, background 0.18s;
      font-family: 'DM Sans', sans-serif;
    }
    .login-field input:focus {
      border-color: #6366f1;
      background: #fff;
      box-shadow: 0 0 0 3px rgba(99,102,241,0.12);
    }
    .pw-wrap {
      position: relative;
    }
    .pw-wrap input {
      padding-right: 60px !important;
    }
    .pw-toggle {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: #6366f1;
      font-size: 12px;
      font-weight: 700;
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      padding: 4px 6px;
      border-radius: 4px;
      transition: background 0.15s;
    }
    .pw-toggle:hover { background: #eef2ff; }
    .login-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 24px;
    }
    .login-checkbox {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 13px;
      color: #64748b;
      cursor: pointer;
    }
    .login-checkbox input { accent-color: #6366f1; width: 15px; height: 15px; cursor: pointer; }
    .login-submit {
      width: 100%;
      height: 46px;
      background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
      color: #fff;
      border: none;
      border-radius: 10px;
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
      font-family: 'DM Sans', sans-serif;
      transition: opacity 0.18s, transform 0.12s, box-shadow 0.18s;
      letter-spacing: -0.2px;
    }
    .login-submit:hover {
      opacity: 0.92;
      transform: translateY(-1px);
      box-shadow: 0 6px 20px rgba(99,102,241,0.35);
    }
    .login-submit:active { transform: none; }
    .login-help {
      text-align: center;
      margin-top: 20px;
      font-size: 12px;
      color: #94a3b8;
      line-height: 1.6;
    }
    .login-alert {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px 16px;
      background: #fef2f2;
      border: 1px solid #fecaca;
      border-radius: 10px;
      color: #dc2626;
      font-size: 13px;
      font-weight: 500;
      margin-bottom: 20px;
    }
    /* Responsive: stack on mobile */
    @media (max-width: 820px) {
      .login-shell { grid-template-columns: 1fr; }
      .login-brand { display: none; }
      .login-form-panel { padding: 48px 24px; min-height: 100vh; }
    }
  </style>
</head>
<body class="login-body">
  <div class="login-shell">

    <!-- ── Left brand panel ── -->
    <div class="login-brand">
      <a href="index.php" class="brand-logo">
        <svg width="38" height="38" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
          <rect width="32" height="32" rx="8" fill="rgba(255,255,255,0.2)"/>
          <path d="M20 10C20 10 17 8 14 8C10.686 8 8 10.686 8 14C8 17.314 10.686 20 14 20C17 20 19 18.5 20 17" stroke="white" stroke-width="2.5" stroke-linecap="round"/>
          <circle cx="22" cy="14" r="2.5" fill="white"/>
          <path d="M13 24H19" stroke="white" stroke-width="2" stroke-linecap="round"/>
          <path d="M16 20V24" stroke="white" stroke-width="2" stroke-linecap="round"/>
        </svg>
        <span class="brand-logo-text">CEMS</span>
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
        <div style="display:none; align-items:center; gap:10px; margin-bottom:32px;" class="mobile-logo">
          <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect width="32" height="32" rx="8" fill="#6366f1"/>
            <path d="M20 10C20 10 17 8 14 8C10.686 8 8 10.686 8 14C8 17.314 10.686 20 14 20C17 20 19 18.5 20 17" stroke="white" stroke-width="2.5" stroke-linecap="round"/>
            <circle cx="22" cy="14" r="2.5" fill="white"/>
            <path d="M13 24H19" stroke="white" stroke-width="2" stroke-linecap="round"/>
            <path d="M16 20V24" stroke="white" stroke-width="2" stroke-linecap="round"/>
          </svg>
          <span style="font-size:18px; font-weight:800; color:#0f172a; letter-spacing:-0.4px;">CEMS</span>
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
