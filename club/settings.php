<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('club_admin');
$user_id = (int)$_SESSION['user_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $new_name = clean($_POST['club_name'] ?? '');

    // Club code: uppercase alphanumeric, max 10 chars
    $raw_code  = strtoupper(trim($_POST['club_code'] ?? ''));
    $new_code  = preg_replace('/[^A-Z0-9]/', '', $raw_code);
    if (strlen($new_code) > 10) {
        $new_code = substr($new_code, 0, 10);
    }

    if (empty($new_name)) {
        $msg = 'empty_name';
    } else {
        // Check club_code uniqueness (excluding current club)
        if (!empty($new_code)) {
            $code_check = $pdo->prepare("SELECT id FROM users WHERE club_code = ? AND id != ?");
            $code_check->execute([$new_code, $user_id]);
            if ($code_check->fetch()) {
                $msg = 'code_taken';
            }
        }

        if ($msg !== 'code_taken') {
            $pdo->prepare("UPDATE users SET club_name = ?, club_code = ? WHERE id = ?")
                ->execute([$new_name, $new_code ?: null, $user_id]);
            log_action($pdo, 'update_club_settings', "Club admin $user_id updated club name to: $new_name, code to: $new_code", $user_id);
            $msg = 'success';
        }
    }
}

$row = $pdo->prepare("SELECT club_name, club_code FROM users WHERE id = ?");
$row->execute([$user_id]);
$club_row  = $row->fetch();
$club_name = $club_row['club_name'] ?? '';
$club_code = $club_row['club_code'] ?? '';

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Club Settings | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav club-nav">
    <div class="nav-left">
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
    </div>
    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" class="nav-logo-link">
  <img src="../assets/images/cems-logo.png" alt="CEMS" class="nav-logo" style="height:32px;width:auto;">
</a>
    </div>
    <div class="nav-right">
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container centered-container">
    <div class="form-card">
      <div class="form-header">
        <h1 class="form-title">Club Identity</h1>
        <p class="form-subtitle">This name and code appear to students on the Browse Clubs page.</p>
      </div>
      <?php if ($msg === 'success'): ?>
        <div class="alert alert-success">Club settings updated successfully!</div>
      <?php elseif ($msg === 'code_taken'): ?>
        <div class="alert alert-warning">That club code is already in use by another club. Please choose a different one.</div>
      <?php elseif ($msg === 'empty_name'): ?>
        <div class="alert alert-warning">Club name cannot be empty.</div>
      <?php endif; ?>
      <form class="form" method="POST">
        <?= csrf_field() ?>

        <div class="field">
          <label>Official Club Name</label>
          <input type="text" name="club_name"
                 value="<?= htmlspecialchars($club_name) ?>"
                 placeholder="e.g. AI &amp; Robotics Society" required>
        </div>

        <div class="field">
          <label>Club Code <span class="label-hint">(max 10 characters, uppercase alphanumeric)</span></label>
          <input type="text" name="club_code"
                 value="<?= htmlspecialchars($club_code) ?>"
                 placeholder="e.g. AIC, GDC, ROBO"
                 maxlength="10"
                 class="input-uppercase"
                 oninput="this.value=this.value.toUpperCase().replace(/[^A-Z0-9]/g,'')">
          <p class="field-hint">
            Short identifier displayed as a badge next to your club name. Leave blank to hide.
          </p>
        </div>

        <button type="submit" class="btn-primary btn-submit">Save Changes</button>
      </form>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
