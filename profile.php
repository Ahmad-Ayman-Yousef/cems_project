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
      <a href="<?= dashboard_url() ?>" class="nav-logo-link">
  <img src="../assets/images/cems-logo.png?v=6" alt="CEMS" class="nav-logo" style="height:32px;width:auto;">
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
      <div class="profile-field-group">
        <div class="field">
          <label>Full Name</label>
          <input type="text" value="<?= htmlspecialchars($user['full_name']) ?>" disabled
                 class="input-readonly">
        </div>

        <div class="field">
          <label>Email Address</label>
          <input type="text" value="<?= htmlspecialchars($user['email']) ?>" disabled
                 class="input-readonly">
        </div>

        <div class="field">
          <label>Role</label>
          <input type="text" value="<?= ucfirst(str_replace('_', ' ', $user['role'])) ?>" disabled
                 class="input-readonly">
        </div>
      </div>

      <!-- Password change form -->
      <div class="section-divider">
        <h3 class="section-divider-title">Change Password</h3>
        <form class="form" method="POST">
          <?= csrf_field() ?>

          <div class="field">
            <label>New Password <span class="label-hint">(min. 8 characters)</span></label>
            <input type="password" name="password" placeholder="Enter new password" required>
          </div>

          <div class="field">
            <label>Confirm New Password</label>
            <input type="password" name="confirm_password" placeholder="Confirm new password" required>
          </div>

          <button type="submit" class="btn-primary btn-submit">Update Password</button>
        </form>
      </div>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
