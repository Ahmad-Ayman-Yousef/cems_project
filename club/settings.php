<?php
// Start the session for logged-in user data
session_start();

// Include the database connection
require_once '../core/db.php';

// Include auth helper functions
require_once '../core/auth_check.php';

// Include helper functions like clean(), csrf_verify(), csrf_token(), and log_action()
require_once '../core/helpers.php';

// Only club managers can access this page
require_role('club_admin');

// Get the logged-in user ID
$user_id = (int)$_SESSION['user_id'];

// This variable will hold the result message shown to the user
$msg = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Protect the form with CSRF validation
    csrf_verify();

    // Clean the club name input
    $new_name = clean($_POST['club_name'] ?? '');
    
    // Club code: uppercase alphanumeric, max 10 chars
    $raw_code  = strtoupper(trim($_POST['club_code'] ?? ''));

    // Remove any character that is not A-Z or 0-9
    $new_code  = preg_replace('/[^A-Z0-9]/', '', $raw_code);

    // Limit the code length to 10 characters
    if (strlen($new_code) > 10) {
        $new_code = substr($new_code, 0, 10);
    }

    // Club name cannot be empty
    if (empty($new_name)) {
        $msg = 'empty_name';
    } else {
        // Check club_code uniqueness (excluding current club)
        if (!empty($new_code)) {
            $code_check = $pdo->prepare("SELECT id FROM users WHERE club_code = ? AND id != ?");
            $code_check->execute([$new_code, $user_id]);

            // If another club already uses this code, show error
            if ($code_check->fetch()) {
                $msg = 'code_taken';
            }
        }

        // If the code is not taken, update the database
        if ($msg !== 'code_taken') {
            $pdo->prepare("UPDATE users SET club_name = ?, club_code = ? WHERE id = ?")
                ->execute([$new_name, $new_code ?: null, $user_id]);

            // Log the update action
            log_action($pdo, 'update_club_settings', "Club admin $user_id updated club name to: $new_name, code to: $new_code", $user_id);

            $msg = 'success';
        }
    }
}

// Fetch the latest saved club name and code from the database
$row = $pdo->prepare("SELECT club_name, club_code FROM users WHERE id = ?");
$row->execute([$user_id]);
$club_row  = $row->fetch();

// Store values to show inside the form
$club_name = $club_row['club_name'] ?? '';
$club_code = $club_row['club_code'] ?? '';

// Generate a CSRF token for this page
$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">

  <!-- Responsive viewport -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Browser tab title -->
  <title>Club Settings | CEMS</title>

  <!-- Main CSS -->
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <!-- Top navigation -->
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

  <!-- Main form area -->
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

      <!-- Settings form -->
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

        <!-- Save button -->
        <button type="submit" class="btn-primary btn-submit">Save Changes</button>
      </form>
    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>