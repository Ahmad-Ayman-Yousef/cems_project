<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('system_admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['id'])) {
    csrf_verify();
    $id     = (int)$_POST['id'];
    $action = $_POST['action'];
    $status = ($action === 'approve') ? 'published' : 'rejected';

    $pdo->prepare("UPDATE events SET status = ? WHERE id = ?")->execute([$status, $id]);
    log_action($pdo, $action . '_event', "Admin {$status} event ID $id", (int)$_SESSION['user_id']);
    redirect('approve_events.php?msg=updated');
}

$pending = $pdo->query("
    SELECT events.*, users.full_name AS organizer
    FROM events
    JOIN users ON events.organizer_id = users.id
    WHERE events.status = 'pending'
    ORDER BY created_at DESC
")->fetchAll();

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Approve Events | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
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
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container">
    <h1 class="dash-title page-title">Pending Approvals</h1>
    <p class="dash-subtitle">Review event submissions from organizers and clubs.</p>

    <?php if (isset($_GET['msg'])): ?>
      <div class="alert alert-success">Status updated successfully.</div>
    <?php endif; ?>

    <div class="table-card">
      <?php if (count($pending) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th class="th-event-details">Event Details</th>
              <th>Organizer</th>
              <th>Date</th>
              <th>Capacity</th>
              <th>Status</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($pending as $event): ?>
            <tr>
              <td>
                <strong class="table-title"><?= htmlspecialchars($event['title']) ?></strong>
                <span class="table-subtitle">Location: <?= htmlspecialchars($event['location']) ?></span>
              </td>
              <td><?= htmlspecialchars($event['organizer']) ?></td>
              <td><?= date('M d, Y H:i', strtotime($event['event_date'])) ?></td>
              <td><?= (int)$event['capacity'] ?></td>
              <td><span class="badge badge-pending">Pending</span></td>
              <td>
                <div class="action-buttons">
                  <form method="POST" class="form-inline">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="id"          value="<?= (int)$event['id'] ?>">
                    <input type="hidden" name="action"      value="approve">
                    <button type="submit" class="btn-action btn-approve">Approve</button>
                  </form>
                  <form method="POST" class="form-inline">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="id"          value="<?= (int)$event['id'] ?>">
                    <input type="hidden" name="action"      value="reject">
                    <button type="submit" class="btn-action btn-reject">Reject</button>
                  </form>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <div class="empty-state">
          <h3>All Caught Up!</h3>
          <p>There are no pending events waiting for approval.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
