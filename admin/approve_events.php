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
      <span><strong><?= htmlspecialchars($_SESSION['user_name']) ?></strong></span>
      <a href="../logout.php" class="btn-logout">Logout</a>
    </div>
  </nav>

  <main class="container">
    <h1 class="dash-title" style="margin-top:30px;">Pending Approvals</h1>
    <p class="dash-subtitle">Review event submissions from organizers and clubs.</p>

    <?php if (isset($_GET['msg'])): ?>
      <div class="alert alert-success">Status updated successfully.</div>
    <?php endif; ?>

    <div class="table-card">
      <?php if (count($pending) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th style="width:38%;">Event Details</th>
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
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="id"          value="<?= (int)$event['id'] ?>">
                    <input type="hidden" name="action"      value="approve">
                    <button type="submit" class="btn-action btn-approve">Approve</button>
                  </form>
                  <form method="POST" style="display:inline;">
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
