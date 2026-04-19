<?php
session_start();
require_once 'core/db.php';
require_once 'core/auth_check.php';
require_once 'core/helpers.php';

require_auth();

$user_id = (int)$_SESSION['user_id'];
$role    = $_SESSION['user_role'];
$msg     = '';

$dashboard = match ($role) {
    'system_admin'    => 'admin/dashboard.php',
    'club_admin'      => 'club/dashboard.php',
    'event_organizer' => 'organizer/dashboard.php',
    default           => 'student/dashboard.php',
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $new_password     = $_POST['password']         ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($new_password)) {
        $msg = "<div class='alert alert-warning'>Please enter a new password.</div>";
    } elseif (strlen($new_password) < 8) {
        $msg = "<div class='alert alert-warning'>Password must be at least 8 characters.</div>";
    } elseif ($new_password !== $confirm_password) {
        $msg = "<div class='alert alert-warning'>Passwords do not match.</div>";
    } else {
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$hash, $user_id]);
        log_action($pdo, 'change_password', "User $user_id changed their password", $user_id);
        $msg = "<div class='alert alert-success'>Password updated successfully!</div>";
    }
}

$user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile | CEMS</title>
  <link rel="stylesheet" href="assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav">
    <div class="nav-left">
      <a href="<?= $dashboard ?>" class="btn-back">&larr; Back to Dashboard</a>
    </div>
    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" style="display:flex;align-items:center;gap:8px;text-decoration:none;">
  <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect width="32" height="32" rx="8" fill="#6366f1"/>
    <path d="M20 10C20 10 17 8 14 8C10.686 8 8 10.686 8 14C8 17.314 10.686 20 14 20C17 20 19 18.5 20 17" stroke="white" stroke-width="2.5" stroke-linecap="round"/>
    <circle cx="22" cy="14" r="2.5" fill="white"/>
    <path d="M13 24H19" stroke="white" stroke-width="2" stroke-linecap="round"/>
    <path d="M16 20V24" stroke="white" stroke-width="2" stroke-linecap="round"/>
  </svg>
  <span style="font-size:16px; font-weight:700; color:#1a1a2e; letter-spacing:-0.3px;">CEMS</span>
</a>
    </div>
    <div class="nav-right">
      <span>Signed in as <strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
      <a href="logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container centered-container">
    <div class="form-card">
      <div class="form-header">
        <h1 class="form-title">My Profile</h1>
        <p class="form-subtitle">Your account details. Only your password can be changed.</p>
      </div>

      <?= $msg ?>

      <!-- Read-only info section -->
      <div style="margin-bottom:20px;">
        <div class="field">
          <label>Full Name</label>
          <input type="text" value="<?= htmlspecialchars($user['full_name']) ?>" disabled
                 style="background:#f1f5f9; color:#64748b;">
        </div>

        <div class="field">
          <label>Email Address</label>
          <input type="text" value="<?= htmlspecialchars($user['email']) ?>" disabled
                 style="background:#f1f5f9; color:#64748b;">
        </div>

        <div class="field">
          <label>Role</label>
          <input type="text" value="<?= ucfirst(str_replace('_', ' ', $user['role'])) ?>" disabled
                 style="background:#f1f5f9; color:#64748b;">
        </div>
      </div>

      <!-- Password change form -->
      <div style="border-top:1px solid var(--border-color); padding-top:20px;">
        <h3 style="font-size:16px; margin:0 0 15px; color:var(--text-main);">Change Password</h3>
        <form class="form" method="POST">
          <?= csrf_field() ?>

          <div class="field">
            <label>New Password <span style="font-weight:normal; color:#64748b;">(min. 8 characters)</span></label>
            <input type="password" name="password" placeholder="Enter new password" required>
          </div>

          <div class="field">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" placeholder="Confirm new password" required>
          </div>

          <button type="submit" class="btn-primary" style="margin-top:10px;">Update Password</button>
        </form>
      </div>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
