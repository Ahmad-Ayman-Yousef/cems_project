<?php
session_start();
require_once '../core/db.php';
require_once '../core/auth_check.php';
require_once '../core/helpers.php';

require_role('club_admin');
$club_admin_id = (int)$_SESSION['user_id'];

// Handle approve/reject/remove via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    
    if (isset($_POST['approve_id'])) {
        $sid = (int)$_POST['approve_id'];
        $pdo->prepare("UPDATE club_memberships SET status = 'approved', approved_at = NOW() WHERE student_id = ? AND club_admin_id = ?")
            ->execute([$sid, $club_admin_id]);
        log_action($pdo, 'approve_member', "Club admin $club_admin_id approved student $sid", $club_admin_id);
        redirect('members.php?msg=approved');
    }
    
    if (isset($_POST['reject_id'])) {
        $sid = (int)$_POST['reject_id'];
        $pdo->prepare("UPDATE club_memberships SET status = 'rejected' WHERE student_id = ? AND club_admin_id = ?")
            ->execute([$sid, $club_admin_id]);
        log_action($pdo, 'reject_member', "Club admin $club_admin_id rejected student $sid", $club_admin_id);
        redirect('members.php?msg=rejected');
    }
    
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

$csrf = csrf_token();
$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Club Roster | CEMS</title>
  <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>
  <nav class="dash-nav club-nav">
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
    <div class="page-header-row">
      <div>
        <h1 class="dash-title" style="margin-top:30px;">Club Roster</h1>
        <p class="dash-subtitle">Approve join requests and manage your members.</p>
      </div>
      <div class="header-actions">
        <span class="stat-badge">Members: <strong><?= count($members) ?></strong></span>
        <?php if (count($pending_requests) > 0): ?>
          <span class="stat-badge" style="border-color:#ffedd5; color:#c2410c;">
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
    <div class="table-card" style="margin-bottom:30px;">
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
            <td><strong><?= htmlspecialchars($req['full_name']) ?></strong></td>
            <td><a href="mailto:<?= htmlspecialchars($req['email']) ?>" class="table-link"><?= htmlspecialchars($req['email']) ?></a></td>
            <td><?= date('M d, Y H:i', strtotime($req['requested_at'])) ?></td>
            <td>
              <div class="action-buttons">
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="_csrf_token" value="<?= htmlspecialchars($csrf) ?>">
                  <input type="hidden" name="approve_id" value="<?= (int)$req['id'] ?>">
                  <button type="submit" class="btn-action btn-approve">Approve</button>
                </form>
                <form method="POST" style="display:inline;">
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
                <form method="POST" style="display:inline;"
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
        <div class="empty-state">
          <h3>No Approved Members Yet</h3>
          <p>Approve pending join requests above to add members.</p>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer class="footer">&copy; 2026 CEMS &mdash; Alfaisal University</footer>
</body>
</html>
