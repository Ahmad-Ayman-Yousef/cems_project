<?php
// Start the session to access logged-in user data
session_start();

// Include database connection
require_once '../core/db.php';

// Include role/auth checking
require_once '../core/auth_check.php';

// Include helper functions like csrf_verify(), redirect(), and log_action()
require_once '../core/helpers.php';

// Only club managers can access this page
require_role('club_admin');

// Get the logged-in club manager ID
$club_admin_id = (int)$_SESSION['user_id'];

// Handle approve/reject/remove via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF token before allowing any database change
    csrf_verify();
    
    // If the form sent approve_id, approve that student's membership request
    if (isset($_POST['approve_id'])) {
        $sid = (int)$_POST['approve_id'];

        $pdo->prepare("UPDATE club_memberships SET status = 'approved', approved_at = NOW() WHERE student_id = ? AND club_admin_id = ?")
            ->execute([$sid, $club_admin_id]);

        // Log the action in system logs
        log_action($pdo, 'approve_member', "Club admin $club_admin_id approved student $sid", $club_admin_id);

        // Redirect to prevent form resubmission and show success message
        redirect('members.php?msg=approved');
    }
    
    // If the form sent reject_id, reject that pending request
    if (isset($_POST['reject_id'])) {
        $sid = (int)$_POST['reject_id'];

        $pdo->prepare("UPDATE club_memberships SET status = 'rejected' WHERE student_id = ? AND club_admin_id = ?")
            ->execute([$sid, $club_admin_id]);

        log_action($pdo, 'reject_member', "Club admin $club_admin_id rejected student $sid", $club_admin_id);
        redirect('members.php?msg=rejected');
    }
    
    // If the form sent remove_id, remove that student from the club completely
    if (isset($_POST['remove_id'])) {
        $sid = (int)$_POST['remove_id'];

        $pdo->prepare("DELETE FROM club_memberships WHERE student_id = ? AND club_admin_id = ?")
            ->execute([$sid, $club_admin_id]);

        log_action($pdo, 'remove_member', "Club admin $club_admin_id removed student $sid", $club_admin_id);
        redirect('members.php?msg=removed');
    }
}

// Fetch pending requests
$pending_stmt = $pdo->prepare("
    SELECT users.id, users.full_name, users.email, club_memberships.requested_at
    FROM users
    JOIN club_memberships ON users.id = club_memberships.student_id
    WHERE club_memberships.club_admin_id = ? AND club_memberships.status = 'pending'
    ORDER BY club_memberships.requested_at DESC
");
$pending_stmt->execute([$club_admin_id]);
$pending_requests = $pending_stmt->fetchAll();

// Fetch approved members
$members_stmt = $pdo->prepare("
    SELECT users.id, users.full_name, users.email, club_memberships.approved_at
    FROM users
    JOIN club_memberships ON users.id = club_memberships.student_id
    WHERE club_memberships.club_admin_id = ? AND club_memberships.status = 'approved'
    ORDER BY users.full_name ASC
");
$members_stmt->execute([$club_admin_id]);
$members = $members_stmt->fetchAll();

// Generate CSRF token for the forms on this page
$csrf = csrf_token();

// Read any success message passed in the URL
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">

  <!-- Browser tab title -->
  <title>Club Roster | CEMS</title>

  <!-- Main stylesheet -->
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <!-- Top nav -->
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

  <!-- Main page area -->
  <main class="container">
    <div class="page-header-row">
      <div>
        <h1 class="dash-title page-title">Club Roster</h1>
        <p class="dash-subtitle">Approve join requests and manage your members.</p>
      </div>

      <!-- Quick counters -->
      <div class="header-actions">
        <span class="stat-badge">Members: <strong><?= count($members) ?></strong></span>

        <?php if (count($pending_requests) > 0): ?>
          <span class="stat-badge stat-badge-pending">
            Requests: <strong><?= count($pending_requests) ?></strong>
          </span>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($msg === 'approved'): ?>
      <div class="alert alert-success">Member approved successfully.</div>
    <?php elseif ($msg === 'rejected'): ?>
      <div class="alert alert-success">Request declined.</div>
    <?php elseif ($msg === 'removed'): ?>
      <div class="alert alert-success">Member removed successfully.</div>
    <?php endif; ?>

    <!-- Pending Join Requests -->
    <?php if (count($pending_requests) > 0): ?>
    <h2 class="section-label">Pending Join Requests</h2>

    <div class="table-card">
      <table class="data-table">
        <thead>
          <tr>
            <th>Student Name</th>
            <th>Email</th>
            <th>Requested</th>
            <th>Actions</th>
          </tr>
        </thead>

        <tbody>
          <?php foreach ($pending_requests as $req): ?>
          <tr>
            <!-- Safe output of student name -->
            <td><strong><?= htmlspecialchars($req['full_name']) ?></strong></td>

            <!-- Clickable email -->
            <td><a href="mailto:<?= htmlspecialchars($req['email']) ?>" class="table-link"><?= htmlspecialchars($req['email']) ?></a></td>

            <!-- Request date -->
            <td><?= date('M d, Y H:i', strtotime($req['requested_at'])) ?></td>

            <td>
              <div class="action-buttons">
                <!-- Approve form -->
                <form method="POST" class="form-inline">
                  <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="approve_id" value="<?= (int)$req['id'] ?>">
                  <button type="submit" class="btn-action btn-approve">Approve</button>
                </form>

                <!-- Reject form -->
                <form method="POST" class="form-inline">
                  <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="reject_id" value="<?= (int)$req['id'] ?>">
                  <button type="submit" class="btn-action btn-reject">Decline</button>
                </form>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <!-- Approved Members -->
    <h2 class="section-label">Active Members</h2>

    <div class="table-card">
      <?php if (count($members) > 0): ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Name</th>
              <th>Email</th>
              <th>Joined</th>
              <th>Status</th>
              <th>Action</th>
            </tr>
          </thead>

          <tbody>
            <?php foreach ($members as $m): ?>
            <tr>
              <td><strong><?= htmlspecialchars($m['full_name']) ?></strong></td>
              <td><a href="mailto:<?= htmlspecialchars($m['email']) ?>" class="table-link"><?= htmlspecialchars($m['email']) ?></a></td>
              <td><?= $m['approved_at'] ? date('M d, Y', strtotime($m['approved_at'])) : '—' ?></td>
              <td><span class="badge badge-published">Active</span></td>
              <td>
                <!-- Remove member form -->
                <form method="POST" class="form-inline"
                      onsubmit="return confirm('Remove this student from your club?');">
                  <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="remove_id" value="<?= (int)$m['id'] ?>">
                  <button type="submit" class="btn-delete">Remove</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <!-- Empty state if no approved members yet -->
        <div class="empty-state">
          <h3>No Approved Members Yet</h3>
          <p>Approve pending join requests above to add members.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <!-- Footer -->
  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>