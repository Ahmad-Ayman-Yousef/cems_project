<?php
// Start session for authentication and admin identity
session_start();

// Load shared core files
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

// To give permission only to the admin 
require_role('system_admin');

// Feedback message 
$msg = '';

// Handle approval or rejection requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['event_id'], $_POST['action'])) {

    // Validate CSRF token 
    csrf_verify();

    $event_id = (int)$_POST['event_id'];
    $action   = $_POST['action'];

    // If the admin approves the event then update its status to published
    if ($action === 'approve') {
        $pdo->prepare("UPDATE events SET status = 'published' WHERE id = ?")
            ->execute([$event_id]); // execute to update the database

        log_action( //Record the approval 
            $pdo,
            'approve_event',
            "Approved event ID $event_id",
            (int)$_SESSION['user_id'] // The ID of the admin performing the action
        );

        $msg = 'approved'; // Approval feedback message 
    }

    // If the admin rejects the event 
    if ($action === 'reject') {
        $pdo->prepare("UPDATE events SET status = 'rejected' WHERE id = ?") 
            ->execute([$event_id]); // execute to update the database 

        log_action( // Record the rejection action in the logs
            $pdo,
            'reject_event',
            "Rejected event ID $event_id",
            (int)$_SESSION['user_id'] 
        );

        $msg = 'rejected'; // Rejection feedback message
    }
}

// Get all pending events 
$stmt = $pdo->query("
    SELECT e.*, u.full_name
    FROM events e
    JOIN users u ON e.organizer_id = u.id
    WHERE e.status = 'pending'
    ORDER BY e.event_date ASC
"); // Sql query 

$events = $stmt->fetchAll(); // To display the pending events in a table
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <!-- Metadata and stylesheet -->
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Approve Events | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>

  <!-- Navigation bar -->
  <nav class="dash-nav admin-nav">
    <div class="nav-left">
      <a href="dashboard.php" class="btn-back">&larr; Dashboard</a>
    </div>

    <div class="nav-center">
      <a href="<?= dashboard_url() ?>" class="nav-logo-link">
        <img src="../assets/images/cems-logo.png" alt="CEMS" class="nav-logo" style="height:32px;width:auto;">
      </a>
    </div>

    <div class="nav-right">
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <!-- Main content -->
  <main class="container">

    <!-- Page heading -->
    <h1 class="dash-title page-title">Pending Event Approvals</h1>
    <p class="dash-subtitle">Review submitted events before publishing them.</p>

    <!-- Success messages -->
    <?php if ($msg === 'approved'): ?>
      <div class="alert alert-success">Event approved successfully.</div>
    <?php endif; ?>
    <!-- Rejection messages -->
    <?php if ($msg === 'rejected'): ?>
      <div class="alert alert-danger">Event rejected successfully.</div>
    <?php endif; ?>

    <!-- Events table -->
    <div class="table-card">

      <?php if (count($events) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Title</th>
              <th>Organizer</th>
              <th>Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>

          <!-- Display one row for each pending event -->
          <?php foreach ($events as $event): ?>
            <tr>
              <td><?= htmlspecialchars($event['title']) ?></td>
              <td><?= htmlspecialchars($event['full_name']) ?></td>
              <td><?= htmlspecialchars(date('M d, Y', strtotime($event['event_date']))) ?></td>
              <td>

                <!-- Approval form -->
                <form method="POST" class="form-inline">
                  <?= csrf_field(); ?>
                  <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                  <input type="hidden" name="action" value="approve">
                  <button type="submit" class="btn-primary">Approve</button>
                </form>

                <!-- Rejection form -->
                <form method="POST" class="form-inline">
                  <?= csrf_field(); ?>
                  <input type="hidden" name="event_id" value="<?= (int)$event['id'] ?>">
                  <input type="hidden" name="action" value="reject">
                  <button type="submit" class="btn-delete">Reject</button>
                </form>

              </td>
            </tr>
          <?php endforeach; ?>

          </tbody>
        </table>

      <?php else: ?>
        <!-- Empty state shown when there are no pending events -->
        <div class="empty-state">
          <h3>No Pending Events</h3>
          <p>All event submissions have been reviewed.</p>
        </div>
      <?php endif; ?>

    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
