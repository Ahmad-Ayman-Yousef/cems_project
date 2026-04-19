<?php
// Start session so the current admin can be identified
session_start();

// Initialize the database connection and other shared functions
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

// Validte that only the system admin can access 
require_role('system_admin');

// Freedback message 
$msg = '';

// Handle admin actions 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'], $_POST['action'])) { 

    // Validate CSRF token 
    csrf_verify();

    $user_id = (int)$_POST['user_id'];
    $action  = $_POST['action'];

    // If admin approved the club then 
    if ($action === 'approve') {
        $pdo->prepare(" 
            UPDATE users
            SET club_status = 'approved'
            WHERE id = ? AND role = 'club_admin'
        ")->execute([$user_id]); // execute to update the database

        log_action( // Record the approval action in the logs
            $pdo,
            'approve_club',
            "Approved club admin ID $user_id",
            (int)$_SESSION['user_id']
        );

        $msg = 'approved';
    }

    // If admin rejected the club then 
    if ($action === 'reject') {
        $pdo->prepare("
            UPDATE users
            SET club_status = 'rejected'
            WHERE id = ? AND role = 'club_admin'
        ")->execute([$user_id]); 

        log_action( // Record the rejection action in the logs
            $pdo,
            'reject_club',
            "Rejected club admin ID $user_id",
            (int)$_SESSION['user_id']
        );
        // Feedback message 
        $msg = 'rejected';
    }

    // Handle the deleton of club admin
    if ($action === 'delete') {
        $pdo->prepare("
            DELETE FROM users
            WHERE id = ? AND role = 'club_admin'
        ")->execute([$user_id]);

        log_action(
            $pdo,
            'delete_club',
            "Deleted club admin ID $user_id",
            (int)$_SESSION['user_id']
        );

        $msg = 'deleted';
    }
}

// Retrieve all club admin accounts waiting for review.
$stmt = $pdo->query("
    SELECT *
    FROM users
    WHERE role = 'club_admin'
    ORDER BY created_at DESC
");

$clubs = $stmt->fetchAll(); // Display the pending club accounts 
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Basic page metadata and stylesheet -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Approve Clubs | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>

  <!-- Top navigation bar -->
  <nav class="dash-nav admin-nav">
    <div class="nav-left">
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
    </div>

    <!-- Center logo -->
    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" class="nav-logo-link">
<<<<<<< HEAD
  <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
    <rect width="32" height="32" rx="8" fill="#6366f1"/>
    <path d="M20 10C20 10 17 8 14 8C10.686 8 8 10.686 8 14C8 17.314 10.686 20 14 20C17 20 19 18.5 20 17" stroke="white" stroke-width="2.5" stroke-linecap="round"/>
    <circle cx="22" cy="14" r="2.5" fill="white"/>
    <path d="M13 24H19" stroke="white" stroke-width="2" stroke-linecap="round"/>
    <path d="M16 20V24" stroke="white" stroke-width="2" stroke-linecap="round"/>
  </svg>
  <span class="nav-logo-text">CEMS</span>
</a>
=======
        <span class="nav-logo-text">CEMS</span>
      </a>
>>>>>>> parent of 7ec560d (Refactor: deduplicate & comment style.css, add logo image, update login panel background)
    </div>

    <!-- Logout action -->
    <div class="nav-right">
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <!-- Main content -->
  <main class="container">

    <!-- Page title -->
    <h1 class="dash-title page-title">Club Approval Requests</h1>
    <p class="dash-subtitle">Review club manager accounts and update their status.</p>

    <!-- Feedback messages -->
    <?php if ($msg === 'approved'): ?>
      <div class="alert alert-success">Club approved successfully.</div>
    <?php endif; ?>

    <?php if ($msg === 'rejected'): ?>
      <div class="alert alert-danger">Club rejected successfully.</div>
    <?php endif; ?>

    <?php if ($msg === 'deleted'): ?>
      <div class="alert alert-danger">Club account deleted successfully.</div>
    <?php endif; ?>

    <!-- Clubs table -->
    <div class="table-card">
      <table class="data-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Club Code</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>

        <!-- Render one row per club account -->
        <?php foreach ($clubs as $club): ?>
          <tr>
            <td><?= htmlspecialchars($club['full_name']) ?></td>
            <td><?= htmlspecialchars($club['email']) ?></td>
            <td><?= htmlspecialchars($club['club_code']) ?></td>
            <td><?= htmlspecialchars($club['club_status']) ?></td>
            <td>

              <!-- Approve form -->
              <form method="POST" class="form-inline">
                <?= csrf_field(); ?>
                <input type="hidden" name="user_id" value="<?= (int)$club['id'] ?>">
                <input type="hidden" name="action" value="approve">
                <button type="submit" class="btn-primary">Approve</button>
              </form>

              <!-- Reject form -->
              <form method="POST" class="form-inline">
                <?= csrf_field(); ?>
                <input type="hidden" name="user_id" value="<?= (int)$club['id'] ?>">
                <input type="hidden" name="action" value="reject">
                <button type="submit" class="btn-delete">Reject</button>
              </form>

              <!-- Delete form -->
              <form method="POST" class="form-inline">
                <?= csrf_field(); ?>
                <input type="hidden" name="user_id" value="<?= (int)$club['id'] ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn-delete">Delete</button>
              </form>

            </td>
          </tr>
        <?php endforeach; ?>

        </tbody>
      </table>
    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>